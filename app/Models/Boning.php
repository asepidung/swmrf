<?php

namespace App\Models;

use App\Models\Concerns\HasProductionMaterialRecord;
use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Boning extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasProductionMaterialRecord;

    protected $table = 'bonings';

    protected $fillable = [
        'doc_no', 'boning_date', 'status', 'kunci', 'note', 'legacy_imported', 'created_by',
        'drylog_qty', 'drylog_unit_price', 'drylog_amount',
    ];

    protected $casts = [
        'legacy_imported' => 'boolean',
        'boning_date' => 'date',
        'kunci' => 'boolean',
        'drylog_qty' => 'integer',
        'drylog_unit_price' => 'decimal:4',
        'drylog_amount' => 'decimal:2',
    ];

    /**
     * Buka boning hasil impor untuk costing (kejadian luar biasa, mis. boning 1 November yang memang perlu dicosting).
     * Dijaga izin `reopen_boning_for_costing` di sini (bukan hanya di tombol); alasan wajib dan tercatat di riwayat aktivitas.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException tanpa izin
     * @throws \RuntimeException bila boning bukan hasil impor atau alasan kosong
     */
    public function reopenForCosting(string $reason, ?User $by = null): void
    {
        $by ??= auth()->user();

        if (! $by?->hasPermission('reopen_boning_for_costing')) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('You are not allowed to reopen bonings for costing.'));
        }

        if (! $this->legacy_imported) {
            throw new \RuntimeException(__('This boning is not an imported record.'));
        }

        if (trim($reason) === '') {
            throw new \RuntimeException(__('A reason is required.'));
        }

        $this->legacy_imported = false;
        $this->save();

        activity('boning')
            ->performedOn($this)
            ->causedBy($by)
            ->withProperties(['reason' => $reason])
            ->log('Boning hasil impor dibuka untuk costing: '.$this->doc_no);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_by) && Auth::check()) {
                $model->created_by = Auth::id();
            }

            if (empty($model->doc_no)) {
                /*
                 * Dulu nomornya dihitung dari COUNT baris, bukan dari nomor
                 * terakhir -- satu-satunya generator di aplikasi ini yang
                 * begitu.
                 *
                 * Akibatnya nomor bisa TERULANG: satu dokumen yang dihapus
                 * permanen membuat hitungan turun, dan dokumen berikutnya
                 * memakai nomor yang sudah dipakai, langsung menabrak unique
                 * index dengan error yang tidak menjelaskan apa-apa. Tidak ada
                 * pula penguncian, sehingga dua penyimpanan bersamaan
                 * mendapat hitungan yang sama.
                 */
                $model->doc_no = DocumentNumber::next(
                    query: static::withTrashed(),
                    column: 'doc_no',
                    prefix: 'BN'.date('y'),
                    padding: 3,
                );
            }

            if (empty($model->status)) {
                $model->status = 'OPEN';
            }
        });
    }

    public function carcasses(): HasMany
    {
        return $this->hasMany(BoningCarcass::class, 'boning_id');
    }

    public function materialUsages(): MorphMany
    {
        return $this->morphMany(MaterialUsage::class, 'usageable');
    }

    /** Laporan QC yang mendampingi dokumen ini. */
    public function qcReports(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(\App\Models\QcReport::class, 'reportable');
    }

    /** Costing (Mesin HPP, issue #480) untuk boning ini -- satu boning satu costing. */
    public function costing(): HasOne
    {
        return $this->hasOne(Costing::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BoningItem::class, 'boning_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // =================================================================
    // Mengapa TIDAK ADA hitungan susut di sini
    // =================================================================
    //
    // Keputusan Project Owner, 5 September 2026, dan alasannya ada pada bentuk
    // pekerjaannya sendiri.
    //
    // Kulit dan offal diberi label DI DALAM dokumen boning yang sama. Itu
    // satu-satunya pintu agar keduanya punya stok: kontraktor mengambilnya
    // hari itu juga, dan untuk membawa barang dibutuhkan DO, yang butuh Sales
    // Order, yang butuh Tally, yang butuh STOK.
    //
    // Akibatnya hasil sebuah boning memuat barang yang tidak berasal dari
    // karkasnya:
    //
    //     bahan = karkas + buntut
    //     hasil = daging + offal + kulit
    //
    // sehingga tiap batch akan terbaca hasilnya jauh melebihi bahannya. Alarm
    // palsu pada SETIAP dokumen, yang justru mengajari orang mengabaikan
    // alarm.
    //
    // Bisa diperbaiki dengan menandai produk mana yang by-product karkas,
    // tetapi itu menambah satu daftar yang harus dirawat manusia demi angka
    // yang memang tidak dibutuhkan. Jangan menghidupkannya kembali tanpa
    // membaca alur satu batch boning di `agents.md` lebih dulu.
    //
    // Yang TETAP ADA dan berbeda urusan: `Carcass::yieldPercent()` -- berapa
    // persen bobot hidup yang menjadi karkas. Ia tidak menyentuh hasil boning
    // sama sekali.

    public function bomLabels(): \Illuminate\Support\Collection
    {
        return $this->items;
    }

    /**
     * Kunci batch ini.
     *
     * SATU RUMAH untuk seluruh syaratnya. Sebelumnya penguncian hanya menyetel
     * penanda langsung dari halaman, tanpa satu pun pemeriksaan.
     *
     * Izin TIDAK diperiksa di sini. Model memegang aturannya, halaman
     * memegang kewenangannya.
     *
     * @throws \RuntimeException
     */
    /**
     * Boning yang masih terbuka pada tanggal itu untuk supplier karkas yang dipilih. Dipakai Draft Boning untuk mengingatkan bahwa
     * karkasnya mungkin seharusnya DITAMBAHKAN ke boning itu (dua kejadian boning terpisah: 16 dan 19 Desember 2026).
     *
     * @param  array<int, int>  $carcassIds
     * @return array<int, string>  nomor batch
     */
    public static function openForSameSupplier(array $carcassIds, mixed $date): array
    {
        if ($carcassIds === [] || blank($date)) {
            return [];
        }

        $suppliers = Carcass::with('weighing.receiving')->findMany($carcassIds)
            ->map(fn (Carcass $carcass) => $carcass->weighing?->receiving?->supplier_id)
            ->filter()->unique()->values();

        if ($suppliers->isEmpty()) {
            return [];
        }

        return static::query()
            ->where('kunci', false)
            ->whereDate('boning_date', \Illuminate\Support\Carbon::parse($date)->toDateString())
            ->whereHas('carcasses.carcass.weighing.receiving', fn ($q) => $q->whereIn('supplier_id', $suppliers))
            ->orderBy('doc_no')
            ->pluck('doc_no')
            ->all();
    }

    /**
     * Menambah karkas ke boning yang belum dikunci, walau sudah berisi label (Ayah, 16 Desember 2026): pemotongan yang
     * karkasnya dipecah (mis. 30 + 20 ekor) tetap jadi SATU boning, dan yang 30 bisa dilabel serta di-tally lebih dulu.
     * Hanya karkas yang masih menunggu di Draft Boning.
     *
     * @param  array<int, int|string>  $carcassIds
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException tanpa izin `edit_bonings`
     * @throws \RuntimeException bila boning terkunci atau karkas sudah dipakai
     */
    public function addCarcasses(array $carcassIds, ?User $by = null): void
    {
        $by ??= auth()->user();

        if (! $by?->hasPermission('edit_bonings')) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('You are not allowed to add carcasses to a boning.'));
        }

        $carcassIds = array_values(array_unique(array_map('intval', $carcassIds)));

        \Illuminate\Support\Facades\DB::transaction(function () use ($carcassIds, $by) {
            $locked = static::whereKey($this->id)->lockForUpdate()->first();

            if (! $locked || $locked->kunci) {
                throw new \RuntimeException(__('This boning is already locked.'));
            }

            $free = Carcass::query()->whereKey($carcassIds)->lockForUpdate()->waitingForBoning()->get();

            if ($carcassIds === [] || $free->count() !== count($carcassIds)) {
                throw new \RuntimeException(__('Some carcasses have just been used by another boning. Please reload and choose again.'));
            }

            foreach ($free as $carcass) {
                $locked->carcasses()->create(['carcass_id' => $carcass->id]);
            }

            activity()->performedOn($locked)->causedBy($by)
                ->withProperties(['carcasses' => $free->pluck('carcass_number')->all()])
                ->log('carcass_added');
        });
    }

    public function lock(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            // Baris dikunci dan dibaca ULANG dari basis data sebelum
            // ditulis. Tanpa ini, dua klik Lock yang bersamaan (klik ganda,
            // atau dua orang) bisa sama-sama lolos pemeriksaan `kunci` di
            // bawah -- yang membaca state PHP, bukan baris yang sungguh
            // dikunci -- dan sama-sama mencoba mengunci.
            $locked = static::whereKey($this->id)->lockForUpdate()->first();

            if (! $locked || $locked->kunci) {
                throw new \RuntimeException(__('This boning is already locked.'));
            }

            // Tiap boning WAJIB punya karkas.
            //
            // Syarat ini sempat dicabut karena disangka ada dokumen boning khusus
            // kulit dan offal yang tidak punya karkas. Itu salah baca: kulit dan
            // offal DIBERI LABEL DI DALAM boning yang sama, yang karkasnya memang
            // dipilih saat dokumennya dibuat. Project Owner:
            //
            //   "pas create boning kan kita pilih karkas mana yang di boning
            //    bahkan bisa pilih beberapa karkas"
            //
            // Jadi tidak pernah ada boning tanpa karkas, dan boning yang tidak
            // menyebut karkasnya adalah dokumen yang belum selesai dibuat.
            if ($this->carcasses()->doesntExist()) {
                throw new \RuntimeException(__('This boning has no carcass yet.'));
            }

            // Satu karkas tidak boleh dihitung di dua boning terkunci: biaya belinya akan terhitung dua kali di costing (B-01).
            $karkasIds = $this->carcasses()->pluck('carcass_id');

            if (BoningCarcass::query()
                ->whereIn('carcass_id', $karkasIds)
                ->where('boning_id', '!=', $this->id)
                ->whereHas('boning', fn ($q) => $q->where('kunci', true))
                ->exists()) {
                throw new \RuntimeException(__('One of the carcasses on this boning is already used by another locked boning.'));
            }

            if ($this->items()->doesntExist()) {
                throw new \RuntimeException(__('This boning has no output goods yet.'));
            }

            // Drylog WAJIB diisi (0 boleh) -- keputusan Owner, 8 Oktober 2026.
            // Bahan terbuang boleh kosong: bisa saja memang tidak ada.
            $locked->refuseToLockWithoutDrylog();

            $locked->forceFill(['kunci' => true, 'status' => 'LOCKED'])->save();
            $locked->finaliseMaterialRecord();
            $this->kunci = true;
            $this->status = 'LOCKED';
        });

        // Tukang costing diberi tahu; boning ini muncul di Draft Costing.
        Costing::notifyBoningLocked($this);
    }

    public function unlock(): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () {
            // Alasan sama dengan lock(): baris dikunci dan dibaca ulang
            // sebelum ditulis, supaya dua klik Unlock bersamaan tidak
            // sama-sama lolos.
            $locked = static::whereKey($this->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->kunci) {
                throw new \RuntimeException(__('This boning is not locked.'));
            }

            // Costing yang sudah dikunci menahan boning-nya; unlock costing-nya dulu. Costing yang masih
            // Draft dibiarkan: accounting boleh menyiapkannya sebelum boning dikunci.
            if (Costing::where('boning_id', $locked->id)->where('status', Costing::STATUS_LOCKED)->exists()) {
                throw new \RuntimeException(__('This boning has a locked costing. Unlock the costing first.'));
            }

            $locked->forceFill(['kunci' => false, 'status' => 'OPEN'])->save();
            $locked->releaseMaterialRecord();
            $this->kunci = false;
            $this->status = 'OPEN';
        });
    }
}

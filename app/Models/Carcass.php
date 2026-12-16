<?php

namespace App\Models;

use App\Support\DocumentNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carcass extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $table = 'carcasses';

    protected $fillable = [
        'carcass_number',
        'cattle_weighing_id',
        'kill_date',
        'note',
        'legacy_boned',
        'created_by'
    ];

    protected $casts = [
        'kill_date' => 'date',
        'legacy_boned' => 'boolean',
    ];

    /**
     * Karkas yang menunggu boning: belum dipakai boning mana pun dan bukan riwayat impor legacy (`legacy_boned`).
     * Dipakai Draft Boning dan pilihan karkas di form boning.
     */
    public function scopeWaitingForBoning($query)
    {
        // Lewat relasi `boning`: boning yang dihapus (soft delete) tidak lagi memegang karkasnya, jadi karkas kembali ke Draft Boning.
        return $query->where('legacy_boned', false)->whereDoesntHave('boningCarcasses.boning');
    }

    /**
     * Buka karkas hasil impor untuk boning (kejadian luar biasa, mis. sapi dipotong menjelang go-live dan boning-nya baru sesudahnya).
     * Dijaga izin `reopen_carcass_for_boning` di sini (bukan hanya di tombol); alasan wajib dan tercatat di riwayat aktivitas.
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException tanpa izin
     * @throws \RuntimeException bila karkas bukan riwayat impor atau alasan kosong
     */
    public function reopenForBoning(string $reason, ?User $by = null): void
    {
        $by ??= auth()->user();

        if (! $by?->hasPermission('reopen_carcass_for_boning')) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('You are not allowed to reopen carcasses for boning.'));
        }

        if (! $this->legacy_boned) {
            throw new \RuntimeException(__('This carcass is not an imported record.'));
        }

        if (trim($reason) === '') {
            throw new \RuntimeException(__('A reason is required.'));
        }

        $this->legacy_boned = false;
        $this->save();

        activity('carcass')
            ->performedOn($this)
            ->causedBy($by)
            ->withProperties(['reason' => $reason])
            ->log('Karkas hasil impor dibuka untuk boning: '.$this->carcass_number);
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

            if (empty($model->carcass_number)) {
                $model->carcass_number = DocumentNumber::next(
                    query: static::withTrashed(),
                    column: 'carcass_number',
                    prefix: 'CC#'.date('y'),
                    padding: 3,
                );
            }
        });

        // Cascading Delete
        static::deleting(function ($carcass) {
            if (\App\Models\BoningCarcass::where('carcass_id', $carcass->id)->exists()) {
                throw new \Exception(__('Cannot delete Carcass because it has already been processed into Boning.'));
            }

            if ($carcass->isForceDeleting()) {
                $carcass->items()->forceDelete();
            } else {
                $carcass->items()->delete();
            }
        });

        static::restoring(function ($carcass) {
            $carcass->items()->withTrashed()->restore();
        });
    }

    public function weighing(): BelongsTo
    {
        return $this->belongsTo(CattleWeighing::class, 'cattle_weighing_id');
    }

    /**
     * Laporan QC yang mendampingi dokumen ini.
     *
     * Boleh lebih dari satu: satu pemotongan bisa berlangsung dua giliran,
     * dan pemeriksa yang berbeda menulis laporannya sendiri-sendiri.
     */
    public function qcReports(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(QcReport::class, 'reportable');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CarcassItem::class, 'carcass_id');
    }

    public function boningCarcasses(): HasMany
    {
        return $this->hasMany(BoningCarcass::class, 'carcass_id');
    }

    // =================================================================
    // Rendemen karkas
    // =================================================================

    /**
     * Berat hidup seluruh sapi di dokumen ini.
     *
     * Diambil dari berat TIMBANG ULANG, bukan berat surat jalan -- itu angka
     * yang dipakai perusahaan sebagai kebenaran, dan selisihnya terhadap surat
     * jalan sudah tercatat sendiri sebagai kerugian.
     */
    public function liveWeight(): float
    {
        return round((float) $this->items()
            ->join('cattle_weighing_items', 'carcass_items.cattle_weighing_item_id', '=', 'cattle_weighing_items.id')
            ->sum('cattle_weighing_items.actual_weight'), 2);
    }

    /**
     * Berat terima (surat jalan) seluruh sapi di dokumen ini -- penyebut
     * RENDEMEN sejak keputusan Owner 17 September 2026 (`.agents/hpp.md`
     * §15.1), menggantikan `liveWeight()` (timbang ulang) yang dipakai
     * sebelumnya. `liveWeight()` sendiri TETAP ADA untuk urusan susut
     * perjalanan yang memang butuh timbang ulang -- hanya rendemen yang
     * pindah pembagi.
     */
    public function receivedWeight(): float
    {
        return round((float) $this->items()
            ->join('cattle_weighing_items', 'carcass_items.cattle_weighing_item_id', '=', 'cattle_weighing_items.id')
            ->join('cattle_receiving_items', 'cattle_weighing_items.cattle_receiving_item_id', '=', 'cattle_receiving_items.id')
            ->sum('cattle_receiving_items.initial_weight'), 2);
    }

    /** Berat karkasnya saja: belahan A ditambah belahan B, seluruh ekor. */
    public function carcassWeight(): float
    {
        return round((float) $this->items()->sum(\Illuminate\Support\Facades\DB::raw('carcass_1 + carcass_2')), 2);
    }

    public function hidesWeight(): float
    {
        return round((float) $this->items()->sum('hides'), 2);
    }

    public function tailWeight(): float
    {
        return round((float) $this->items()->sum('tail'), 2);
    }

    /**
     * Berat yang akan MASUK proses boning -- dan sekaligus berat OFFAL.
     *
     * Karkas ditambah buntut. Kulit tidak ikut; ia dijual langsung ke
     * kontraktor.
     *
     * Rumus yang sama ada di aplikasi lama dengan nama `$offal`:
     *
     *     $offal = $totalCarcass + $totalTails;
     *
     * Nama itu sempat dikira SALAH di catatan proyek ini -- karkas ditambah
     * buntut jelas bukan jeroan. Kekeliruannya ada pada yang menuduh, bukan
     * pada kodenya. Project Owner, 4 September 2026:
     *
     *   "ketika sapi di potong, beberapa bagian seperti jeroan hati, usus,
     *    kepala, kaki dan lain-lain itu dipisahkan menjadi 1 item offal nah
     *    untuk beratnya TIDAK DITIMBANG ... total berat karkas a dan karkas b
     *    ditambah buntut ITULAH yang jadi berat offal"
     *
     * Jadi jeroannya memang tidak pernah ditimbang, dan angka ini dipakai
     * sebagai beratnya menurut kesepakatan -- cara yang berlaku di rumah
     * potong modern. Ia BUKAN pengukuran, melainkan konvensi.
     *
     * Karena itu satu angka yang sama menjawab dua pertanyaan berbeda: berapa
     * yang masuk boning, dan berapa berat offal yang dijual. Keduanya memang
     * sama besar. Jangan "diperbaiki" menjadi dua rumus.
     */
    public function boningInputWeight(): float
    {
        return round($this->carcassWeight() + $this->tailWeight(), 2);
    }

    /**
     * Berat offal, menurut kesepakatan.
     *
     * Sengaja diberi nama sendiri walaupun angkanya sama persis dengan
     * `boningInputWeight()`. Yang membacanya sedang menanyakan hal yang
     * berbeda, dan kalau kelak kesepakatannya berubah, hanya satu di antara
     * keduanya yang ikut berubah.
     */
    public function offalWeight(): float
    {
        return $this->boningInputWeight();
    }

    /**
     * Rendemen karkas: berapa persen bobot hidup yang menjadi karkas.
     *
     * Angka baku di rumah potong, dan sudah ADA di aplikasi lama:
     *
     *     $yield = $totalCarcass / $totalLive * 100;
     *
     * Ia HILANG saat aplikasinya ditulis ulang. Diperiksa pada laporan
     * sungguhan tanggal 27 Agustus 2026: 3.943,32 / 6.856,00 = 57,52%, persis
     * angka yang tercetak di sana.
     *
     * Pembaginya BERAT TERIMA (`receivedWeight()`), bukan timbang ulang --
     * keputusan Owner 17 September 2026 (`.agents/hpp.md` §15.1), sama
     * dengan laporan carcass legacy dan sama dengan dasar biaya beli HPP.
     * Sebelumnya memakai timbang ulang dan menolak menghitung sama sekali
     * ("-") kalau ada satu ekor saja yang belum ditimbang ulang -- aturan
     * itu DICABUT di sini bersamaan dengan pindahnya pembagi: berat terima
     * selalu ada sejak sapi datang, jadi alasan penolakannya sudah tidak
     * ada lagi. Timbang ulang tetap dipakai di tempat lain yang memang
     * menjawab pertanyaan susut perjalanan, bukan rendemen.
     *
     * `null` berarti belum bisa dihitung sama sekali (belum ada sapi
     * tercatat) -- bukan nol persen.
     */
    public function yieldPercent(): ?float
    {
        $terima = $this->receivedWeight();

        if ($terima <= 0) {
            return null;
        }

        return round(($this->carcassWeight() / $terima) * 100, 2);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

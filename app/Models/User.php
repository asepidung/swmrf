<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasPushSubscriptions, LogsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'must_change_password',
        'gender',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'is_owner' => 'boolean',
        ];
    }

    /**
     * User master data paling sensitif di aplikasi ini -- mengendalikan
     * akses dan izin -- tapi sebelumnya perubahannya sama sekali tidak
     * tercatat di mana pun. `password` dan `remember_token` dikecualikan
     * KERAS: nilainya sudah ter-hash, tapi hash tetap tidak boleh singgah
     * di `properties` activity log.
     *
     * Perubahan izin lewat `permissions()->sync()` TIDAK tertangkap ini --
     * itu tabel pivot, bukan atribut model. Dicatat manual di
     * `CreateUser`/`EditUser` lewat `activity()->performedOn($user)`.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept(['password', 'remember_token'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected static function booted(): void
    {
        // Akun programmer tertutup bagi semua penonton kecuali dirinya sendiri (lihat kelasnya).
        static::addGlobalScope(new \App\Models\Scopes\HideProgrammerAccounts());
    }

    /**
     * Determine if the user can access the Filament panel.
     */
    /** Wajib ganti kata sandi: ditandai (hasil reset) atau masih memakai kata sandi bawaan lama 1234. */
    public function mustChangePassword(): bool
    {
        return $this->must_change_password || \Illuminate\Support\Facades\Hash::check('1234', $this->password);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    /**
     * Pemilik perusahaan. Satu-satunya yang boleh mengubah hak akses akunnya
     * sendiri (keputusan Ayah, 4 Desember 2026). Sengaja BUKAN kolom yang bisa
     * diisi massal (tidak ada di $fillable): ditandai lewat migrasi/perintah
     * saja, tidak bisa lewat form.
     */
    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    /**
     * Check if the user is a programmer (superuser).
     */
    public function isProgrammer(): bool
    {
        return $this->role === 'programmer';
    }

    /**
     * The permissions that belong to the user.
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions');
    }

    /**
     * Nama izin yang dipegang pengguna ini, diingat selama satu permintaan.
     *
     * @var array<string, true>|null
     */
    private ?array $izinTersimpan = null;

    /**
     * Punya izin ini atau tidak.
     *
     * Jawabannya DIINGAT sampai permintaan berakhir. Sebelumnya tiap
     * pemanggilan menembakkan satu kueri sendiri, dan pemanggilnya banyak:
     * hampir setiap tombol yang menggerakkan angka sungguhan dijaga izin, dan
     * jumlahnya terus bertambah -- Approve dan Unlock retur, batas susut
     * Repack, pembatalan pembayaran, dan seterusnya. Satu halaman daftar dua
     * puluh baris beraksi bisa menembakkan puluhan kueri untuk pertanyaan yang
     * jawabannya sama persis.
     *
     * Seluruh izinnya diambil sekali, bukan satu per satu, karena pengguna
     * yang ditanya satu izin hampir selalu ditanya izin lain di halaman yang
     * sama.
     *
     * Ingatannya HANYA seumur permintaan. Mengubah izin lewat form User
     * berlaku pada permintaan berikutnya, dan itu memang yang terjadi:
     * halamannya dimuat ulang sesudah disimpan.
     */
    public function hasPermission(string $permissionName): bool
    {
        if ($this->isProgrammer()) {
            return true;
        }

        if ($this->izinTersimpan === null) {
            $this->izinTersimpan = $this->permissions()
                ->pluck('name')
                ->flip()
                ->map(fn (): bool => true)
                ->all();
        }

        return isset($this->izinTersimpan[$permissionName]);
    }

    /**
     * Lupakan izin yang sudah diingat.
     *
     * Dipakai sesudah izinnya diubah dalam permintaan yang sama -- misalnya di
     * pengujian, yang menyematkan izin lalu langsung menanyakannya.
     */
    public function forgetCachedPermissions(): static
    {
        $this->izinTersimpan = null;

        return $this;
    }
}


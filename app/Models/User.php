<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_WARGA = 'warga';
    public const ROLE_ADMIN = 'admin_kota';
    public const ROLE_PEKERJA = 'pekerja_wilayah';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'users';
    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_kelurahan',
        'nik',
        'nama_lengkap',
        'email',
        'password',
        'no_telepon',
        'alamat_lengkap',
        'role',
        'status_akun',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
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
        ];
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // Autentikasi tanpa fitur remember me.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class, 'id_kelurahan', 'id_kelurahan');
    }

    public function pengaduanWarga(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_warga', 'id_user');
    }

    public function pengaduanDitangani(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_pekerja', 'id_user');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'id_aktor', 'id_user');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_akun', self::STATUS_AKTIF);
    }

    public function scopePekerja(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_PEKERJA);
    }

    public function isWarga(): bool
    {
        return $this->role === self::ROLE_WARGA;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPekerja(): bool
    {
        return $this->role === self::ROLE_PEKERJA;
    }

    public function isAktif(): bool
    {
        return $this->status_akun === self::STATUS_AKTIF;
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_PEKERJA => 'pekerja.dashboard',
            default => 'warga.dashboard',
        };
    }

    public function loginRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'login.admin',
            self::ROLE_PEKERJA => 'login.pekerja',
            default => 'login.warga',
        };
    }

    public static function labelForRole(?string $role): string
    {
        return match ($role) {
            self::ROLE_ADMIN => 'Admin Kota',
            self::ROLE_PEKERJA => 'Pekerja Wilayah',
            self::ROLE_WARGA => 'Warga',
            default => ucfirst((string) $role),
        };
    }

    public function roleLabel(): string
    {
        return self::labelForRole($this->role);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelurahan extends Model
{
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'kelurahan';
    protected $primaryKey = 'id_kelurahan';

    protected $fillable = [
        'id_kecamatan',
        'kode_kelurahan',
        'nama_kelurahan',
        'kuota_tiket_aktif',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'kuota_tiket_aktif' => 'integer',
        ];
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'id_kecamatan', 'id_kecamatan');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_kelurahan', 'id_kelurahan');
    }

    public function pekerja(): HasMany
    {
        return $this->hasMany(User::class, 'id_kelurahan', 'id_kelurahan')
            ->where('role', User::ROLE_PEKERJA);
    }

    public function pekerjaAktif(): HasMany
    {
        return $this->pekerja()->where('status_akun', User::STATUS_AKTIF);
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_kelurahan', 'id_kelurahan');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', self::STATUS_AKTIF);
    }

    public function isAktif(): bool
    {
        return $this->status_aktif === self::STATUS_AKTIF;
    }
}

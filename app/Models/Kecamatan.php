<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Kecamatan extends Model
{
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'kecamatan';
    protected $primaryKey = 'id_kecamatan';

    protected $fillable = [
        'kode_kecamatan',
        'nama_kecamatan',
        'status_aktif',
    ];

    public function kelurahan(): HasMany
    {
        return $this->hasMany(Kelurahan::class, 'id_kecamatan', 'id_kecamatan');
    }

    public function pengaduan(): HasManyThrough
    {
        return $this->hasManyThrough(
            Pengaduan::class,
            Kelurahan::class,
            'id_kecamatan',
            'id_kelurahan',
            'id_kecamatan',
            'id_kelurahan'
        );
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

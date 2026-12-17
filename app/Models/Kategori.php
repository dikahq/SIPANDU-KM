<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    use HasFactory;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'kategori';
    protected $primaryKey = 'id_kategori';

    protected $fillable = [
        'nama_kategori',
        'deskripsi_kategori',
        'estimasi_sla_hari',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'estimasi_sla_hari' => 'integer',
        ];
    }

    public function pengaduan(): HasMany
    {
        return $this->hasMany(Pengaduan::class, 'id_kategori', 'id_kategori');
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

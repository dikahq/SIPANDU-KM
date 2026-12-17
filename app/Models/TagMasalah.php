<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TagMasalah extends Model
{
    use HasFactory;

    public const URGENSI_RENDAH = 'rendah';
    public const URGENSI_SEDANG = 'sedang';
    public const URGENSI_TINGGI = 'tinggi';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'tag_masalah';
    protected $primaryKey = 'id_tag';

    protected $fillable = [
        'nama_tag',
        'tingkat_urgensi',
        'status_aktif',
    ];

    public function pengaduan(): BelongsToMany
    {
        return $this->belongsToMany(
            Pengaduan::class,
            'pengaduan_tag',
            'id_tag',
            'id_pengaduan'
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengaduan extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const STATUS_DIDISPOSISIKAN = 'didisposisikan';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU_VERIFIKASI => 'Menunggu Verifikasi',
        self::STATUS_DIDISPOSISIKAN => 'Didisposisikan',
        self::STATUS_DIPROSES => 'Diproses',
        self::STATUS_MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    public const STATUS_BADGE_CLASSES = [
        self::STATUS_MENUNGGU_VERIFIKASI => 'text-bg-warning',
        self::STATUS_DIDISPOSISIKAN => 'text-bg-info',
        self::STATUS_DIPROSES => 'text-bg-primary',
        self::STATUS_MENUNGGU_KONFIRMASI => 'text-bg-secondary',
        self::STATUS_SELESAI => 'text-bg-success',
        self::STATUS_DITOLAK => 'text-bg-danger',
    ];

    public const STATUS_FINAL = [
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'pengaduan';
    protected $primaryKey = 'id_pengaduan';

    protected $fillable = [
        'nomor_tiket',
        'id_warga',
        'id_kelurahan',
        'id_kategori',
        'id_pekerja',
        'judul_pengaduan',
        'deskripsi_aduan',
        'alamat_kejadian',
        'foto_bukti_awal',
        'status_terkini',
        'jumlah_reopen',
        'rating_warga',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_reopen' => 'integer',
            'rating_warga' => 'integer',
        ];
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_warga', 'id_user');
    }

    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class, 'id_kelurahan', 'id_kelurahan');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function pekerja(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pekerja', 'id_user');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            TagMasalah::class,
            'pengaduan_tag',
            'id_pengaduan',
            'id_tag'
        );
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'id_pengaduan', 'id_pengaduan')
            ->orderBy('waktu_perubahan')
            ->orderBy('id_riwayat');
    }

    public static function labelStatus(?string $status): string
    {
        if ($status === null || $status === '') {
            return 'Baru';
        }

        return self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function badgeClassStatus(?string $status): string
    {
        return self::STATUS_BADGE_CLASSES[$status ?? ''] ?? 'text-bg-secondary';
    }

    public function statusLabel(): string
    {
        return self::labelStatus($this->status_terkini);
    }

    public function statusBadgeClass(): string
    {
        return self::badgeClassStatus($this->status_terkini);
    }
}

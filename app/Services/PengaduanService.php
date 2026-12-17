<?php

namespace App\Services;

use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PengaduanService
{
    public const BATAS_TIKET_HARIAN_WARGA = 3;
    public const HARI_DETEKSI_DUPLIKAT = 7;
    public const BATAS_REOPEN = 2;
    public const JAM_AUTO_CLOSE = 72;

    /**
     * Peta transisi status yang diizinkan sesuai aturan bisnis SIPANDU-KM.
     *
     * @var array<string, list<string>>
     */
    public const TRANSISI_DIIZINKAN = [
        '' => [
            Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ],
        Pengaduan::STATUS_MENUNGGU_VERIFIKASI => [
            Pengaduan::STATUS_DIDISPOSISIKAN,
            Pengaduan::STATUS_DITOLAK,
        ],
        Pengaduan::STATUS_DIDISPOSISIKAN => [
            Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
            Pengaduan::STATUS_DIPROSES,
        ],
        Pengaduan::STATUS_DIPROSES => [
            Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
        ],
        Pengaduan::STATUS_MENUNGGU_KONFIRMASI => [
            Pengaduan::STATUS_SELESAI,
            Pengaduan::STATUS_DIPROSES,
        ],
        Pengaduan::STATUS_SELESAI => [],
        Pengaduan::STATUS_DITOLAK => [],
    ];

    /**
     * Hitung jumlah tiket yang sudah dibuat warga pada hari kalender ini (Asia/Jakarta).
     */
    public function hitungTiketHariIni(User $warga): int
    {
        $awalHari = now('Asia/Jakarta')->startOfDay();
        $akhirHari = now('Asia/Jakarta')->endOfDay();

        return Pengaduan::query()
            ->where('id_warga', $warga->id_user)
            ->whereBetween('created_at', [$awalHari, $akhirHari])
            ->count();
    }

    /**
     * Cari tiket aktif (belum selesai/ditolak) dengan kelurahan & kategori sama dalam 7 hari terakhir (BR-03).
     *
     * @return Collection<int, Pengaduan>
     */
    public function cariDuplikatAktif7Hari(int $idKelurahan, int $idKategori): Collection
    {
        $batasWaktu = now('Asia/Jakarta')->subDays(self::HARI_DETEKSI_DUPLIKAT);

        return Pengaduan::query()
            ->where('id_kelurahan', $idKelurahan)
            ->where('id_kategori', $idKategori)
            ->whereNotIn('status_terkini', Pengaduan::STATUS_FINAL)
            ->where('created_at', '>=', $batasWaktu)
            ->whereNotNull('nomor_tiket')
            ->orderByDesc('created_at')
            ->get(['id_pengaduan', 'nomor_tiket', 'judul_pengaduan', 'status_terkini', 'created_at']);
    }

    /**
     * Buat tiket pengaduan baru oleh warga secara atomik dengan lockForUpdate (BR-02), cek duplikat (BR-03),
     * unggah foto (BR-04), nomor tiket ADU-TAHUN-XXXX, dan insert riwayat_status awal.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function buatPengaduan(User $warga, array $data, UploadedFile $fotoAwal, bool $konfirmasiDuplikat = false): Pengaduan
    {
        if (! $warga->isWarga() || ! $warga->isAktif()) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya akun warga aktif yang dapat membuat pengaduan.',
            ]);
        }

        // Cek BR-03 sebelum transaksi & simpan file jika belum dikonfirmasi
        $duplikat = $this->cariDuplikatAktif7Hari((int) $data['id_kelurahan'], (int) $data['id_kategori']);
        if ($duplikat->isNotEmpty() && ! $konfirmasiDuplikat) {
            $daftarNomor = $duplikat->pluck('nomor_tiket')->implode(', ');

            throw ValidationException::withMessages([
                'konfirmasi_duplikat' => "Ditemukan pengaduan aktif serupa dalam 7 hari terakhir pada kelurahan dan kategori yang sama ({$daftarNomor}). Centang konfirmasi jika Anda tetap ingin mengirim laporan ini.",
            ]);
        }

        $pathFoto = null;

        try {
            return DB::transaction(function () use ($warga, $data, $fotoAwal, &$pathFoto): Pengaduan {
                // Kunci baris user warga untuk mencegah race condition kuota harian BR-02
                User::query()
                    ->where('id_user', $warga->id_user)
                    ->lockForUpdate()
                    ->firstOrFail();

                $awalHari = now('Asia/Jakarta')->startOfDay();
                $akhirHari = now('Asia/Jakarta')->endOfDay();

                $jumlahHariIni = Pengaduan::query()
                    ->where('id_warga', $warga->id_user)
                    ->whereBetween('created_at', [$awalHari, $akhirHari])
                    ->lockForUpdate()
                    ->count();

                if ($jumlahHariIni >= self::BATAS_TIKET_HARIAN_WARGA) {
                    throw ValidationException::withMessages([
                        'umum' => 'Batas maksimal 3 tiket pengaduan baru per hari kalender telah tercapai (BR-02).',
                    ]);
                }

                $pathFoto = $fotoAwal->store('pengaduan/awal', 'public');

                $pengaduan = Pengaduan::create([
                    'nomor_tiket' => null,
                    'id_warga' => $warga->id_user,
                    'id_kelurahan' => (int) $data['id_kelurahan'],
                    'id_kategori' => (int) $data['id_kategori'],
                    'id_pekerja' => null,
                    'judul_pengaduan' => $data['judul_pengaduan'],
                    'deskripsi_aduan' => $data['deskripsi_aduan'],
                    'alamat_kejadian' => $data['alamat_kejadian'],
                    'foto_bukti_awal' => $pathFoto,
                    'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
                    'jumlah_reopen' => 0,
                    'rating_warga' => null,
                ]);

                $tahun = now('Asia/Jakarta')->format('Y');
                $nomorTiket = sprintf('ADU-%s-%04d', $tahun, $pengaduan->id_pengaduan);
                $pengaduan->update(['nomor_tiket' => $nomorTiket]);

                $pengaduan->tags()->sync($data['tags']);

                $this->validasiTransisiStatus(null, Pengaduan::STATUS_MENUNGGU_VERIFIKASI);

                RiwayatStatus::create([
                    'id_pengaduan' => $pengaduan->id_pengaduan,
                    'id_aktor' => $warga->id_user,
                    'status_sebelumnya' => null,
                    'status_baru' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
                    'catatan_tindakan' => 'Tiket pengaduan baru dikirim oleh warga.',
                    'foto_bukti_tindakan' => null,
                    'waktu_perubahan' => now('Asia/Jakarta'),
                ]);

                return $pengaduan->fresh(['kelurahan.kecamatan', 'kategori', 'tags', 'riwayatStatus']);
            });
        } catch (Throwable $e) {
            if ($pathFoto !== null && Storage::disk('public')->exists($pathFoto)) {
                Storage::disk('public')->delete($pathFoto);
            }

            throw $e;
        }
    }

    /**
     * Terapkan perubahan status pengaduan secara atomik di dalam transaksi database.
     *
     * @param  array<string, mixed>  $atributTambahan
     */
    public function ubahStatus(
        Pengaduan $pengaduan,
        string $statusBaru,
        ?User $aktor = null,
        ?string $catatan = null,
        ?string $fotoBukti = null,
        array $atributTambahan = []
    ): Pengaduan {
        return DB::transaction(function () use ($pengaduan, $statusBaru, $aktor, $catatan, $fotoBukti, $atributTambahan): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $statusSebelumnya = $locked->status_terkini;
            $this->validasiTransisiStatus($statusSebelumnya, $statusBaru);

            $locked->update(array_merge($atributTambahan, [
                'status_terkini' => $statusBaru,
            ]));

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $aktor?->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => $statusBaru,
                'catatan_tindakan' => $catatan,
                'foto_bukti_tindakan' => $fotoBukti,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Koreksi kelurahan pengaduan oleh Admin Kota sebelum disposisi.
     */
    public function koreksiKelurahan(Pengaduan $pengaduan, User $admin, int $idKelurahanBaru): Pengaduan
    {
        if (! $admin->isAdmin() || ! $admin->isAktif()) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya Admin Kota aktif yang dapat mengoreksi kelurahan.',
            ]);
        }

        return DB::transaction(function () use ($pengaduan, $idKelurahanBaru): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_terkini !== Pengaduan::STATUS_MENUNGGU_VERIFIKASI) {
                throw new DomainException('Koreksi kelurahan hanya dapat dilakukan saat tiket berstatus Menunggu Verifikasi.');
            }

            $kelurahanBaru = Kelurahan::query()
                ->with('kecamatan')
                ->where('id_kelurahan', $idKelurahanBaru)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $kelurahanBaru->isAktif() || ! $kelurahanBaru->kecamatan?->isAktif()) {
                throw ValidationException::withMessages([
                    'id_kelurahan' => 'Kelurahan atau kecamatan tujuan sedang berstatus nonaktif.',
                ]);
            }

            $locked->update([
                'id_kelurahan' => $kelurahanBaru->id_kelurahan,
            ]);

            return $locked->fresh(['kelurahan.kecamatan']);
        });
    }

    /**
     * Disposisi pengaduan oleh Admin Kota (BR-06, BR-07) dengan lockForUpdate pada kelurahan tujuan.
     */
    public function disposisikan(
        Pengaduan $pengaduan,
        User $admin,
        int $idKelurahanTujuan,
        ?int $idPekerja = null,
        ?string $catatan = null
    ): Pengaduan {
        if (! $admin->isAdmin() || ! $admin->isAktif()) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya Admin Kota aktif yang dapat melakukan disposisi.',
            ]);
        }

        return DB::transaction(function () use ($pengaduan, $admin, $idKelurahanTujuan, $idPekerja, $catatan): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_DIDISPOSISIKAN);

            // Kunci baris kelurahan tujuan agar cek pekerja aktif (BR-06) & kuota (BR-07) aman dari race condition
            $kelurahan = Kelurahan::query()
                ->with('kecamatan')
                ->where('id_kelurahan', $idKelurahanTujuan)
                ->lockForUpdate()
                ->firstOrFail();

            // BR-06: Kelurahan harus aktif (kecamatan induk juga aktif) dan punya minimal 1 pekerja aktif
            if (! $kelurahan->isAktif() || ! $kelurahan->kecamatan?->isAktif()) {
                throw ValidationException::withMessages([
                    'id_kelurahan' => "Disposisi ditolak (BR-06): Kelurahan {$kelurahan->nama_kelurahan} atau kecamatannya sedang berstatus nonaktif.",
                ]);
            }

            $pekerjaAktifDiKelurahan = User::query()
                ->pekerja()
                ->aktif()
                ->where('id_kelurahan', $kelurahan->id_kelurahan)
                ->lockForUpdate()
                ->get();

            if ($pekerjaAktifDiKelurahan->isEmpty()) {
                throw ValidationException::withMessages([
                    'id_kelurahan' => "Disposisi ditolak (BR-06): Kelurahan {$kelurahan->nama_kelurahan} belum memiliki pekerja wilayah aktif.",
                ]);
            }

            // BR-07: Total tiket didisposisikan + diproses di kelurahan tujuan belum mencapai kuota_tiket_aktif
            $bebanAktif = Pengaduan::query()
                ->where('id_kelurahan', $kelurahan->id_kelurahan)
                ->whereIn('status_terkini', [
                    Pengaduan::STATUS_DIDISPOSISIKAN,
                    Pengaduan::STATUS_DIPROSES,
                ])
                ->lockForUpdate()
                ->count();

            if ($bebanAktif >= $kelurahan->kuota_tiket_aktif) {
                throw ValidationException::withMessages([
                    'id_kelurahan' => "Disposisi ditolak (BR-07): Kuota tiket aktif Kelurahan {$kelurahan->nama_kelurahan} sudah penuh ({$bebanAktif}/{$kelurahan->kuota_tiket_aktif}).",
                ]);
            }

            // Tentukan pekerja wilayah penanggung jawab
            if ($idPekerja !== null) {
                $pekerjaTerpilih = $pekerjaAktifDiKelurahan->firstWhere('id_user', $idPekerja);
                if (! $pekerjaTerpilih) {
                    throw ValidationException::withMessages([
                        'id_pekerja' => "Pekerja yang dipilih tidak aktif atau tidak bertugas di Kelurahan {$kelurahan->nama_kelurahan}.",
                    ]);
                }
            } else {
                $bebanPerPekerja = Pengaduan::query()
                    ->selectRaw('id_pekerja, COUNT(*) as total')
                    ->whereIn('id_pekerja', $pekerjaAktifDiKelurahan->pluck('id_user'))
                    ->whereIn('status_terkini', [
                        Pengaduan::STATUS_DIDISPOSISIKAN,
                        Pengaduan::STATUS_DIPROSES,
                    ])
                    ->groupBy('id_pekerja')
                    ->pluck('total', 'id_pekerja');

                $pekerjaTerpilih = $pekerjaAktifDiKelurahan
                    ->sortBy(fn (User $p) => (int) ($bebanPerPekerja[$p->id_user] ?? 0))
                    ->first();
            }

            $statusSebelumnya = $locked->status_terkini;
            $catatanFinal = $catatan !== null && trim($catatan) !== ''
                ? trim($catatan)
                : "Tiket didisposisikan ke Kelurahan {$kelurahan->nama_kelurahan} (Petugas: {$pekerjaTerpilih->nama_lengkap}).";

            $locked->update([
                'id_kelurahan' => $kelurahan->id_kelurahan,
                'id_pekerja' => $pekerjaTerpilih->id_user,
                'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
            ]);

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $admin->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => Pengaduan::STATUS_DIDISPOSISIKAN,
                'catatan_tindakan' => $catatanFinal,
                'foto_bukti_tindakan' => null,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh(['kelurahan.kecamatan', 'pekerja', 'riwayatStatus']);
        });
    }

    /**
     * Tolak pengaduan oleh Admin Kota (BR-05: alasan wajib minimal 20 karakter, status final).
     */
    public function tolakPengaduan(Pengaduan $pengaduan, User $admin, string $alasan): Pengaduan
    {
        if (! $admin->isAdmin() || ! $admin->isAktif()) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya Admin Kota aktif yang dapat menolak pengaduan.',
            ]);
        }

        $alasanBersih = trim($alasan);
        if (mb_strlen($alasanBersih) < 20) {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan wajib diisi minimal 20 karakter (BR-05).',
            ]);
        }

        return $this->ubahStatus(
            pengaduan: $pengaduan,
            statusBaru: Pengaduan::STATUS_DITOLAK,
            aktor: $admin,
            catatan: $alasanBersih,
            fotoBukti: null,
            atributTambahan: ['id_pekerja' => null]
        );
    }

    /**
     * Mulai proses penanganan tiket oleh pekerja wilayah (didisposisikan -> diproses, isi id_pekerja).
     */
    public function mulaiProses(Pengaduan $pengaduan, User $pekerja, ?string $catatan = null): Pengaduan
    {
        $this->pastikanPekerjaAktif($pekerja);

        return DB::transaction(function () use ($pengaduan, $pekerja, $catatan): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanTiketMilikKelurahanPekerja($locked, $pekerja);
            $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_DIPROSES);

            $statusSebelumnya = $locked->status_terkini;
            $catatanFinal = $catatan !== null && trim($catatan) !== ''
                ? trim($catatan)
                : "Tiket mulai diproses di lapangan oleh {$pekerja->nama_lengkap}.";

            $locked->update([
                'id_pekerja' => $pekerja->id_user,
                'status_terkini' => Pengaduan::STATUS_DIPROSES,
            ]);

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $pekerja->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => Pengaduan::STATUS_DIPROSES,
                'catatan_tindakan' => $catatanFinal,
                'foto_bukti_tindakan' => null,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh(['kelurahan.kecamatan', 'pekerja', 'riwayatStatus']);
        });
    }

    /**
     * Retur tiket dari pekerja wilayah ke Admin Kota (BR-08: wajib catatan, id_pekerja dikosongkan).
     */
    public function returKeAdmin(Pengaduan $pengaduan, User $pekerja, string $catatanRetur): Pengaduan
    {
        $this->pastikanPekerjaAktif($pekerja);

        $catatanBersih = trim($catatanRetur);
        if ($catatanBersih === '') {
            throw ValidationException::withMessages([
                'catatan_retur' => 'Catatan alasan retur wajib diisi (BR-08).',
            ]);
        }

        return DB::transaction(function () use ($pengaduan, $pekerja, $catatanBersih): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanTiketMilikKelurahanPekerja($locked, $pekerja);
            $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_MENUNGGU_VERIFIKASI);

            $statusSebelumnya = $locked->status_terkini;

            $locked->update([
                'id_pekerja' => null,
                'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
            ]);

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $pekerja->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
                'catatan_tindakan' => "[RETUR] {$catatanBersih}",
                'foto_bukti_tindakan' => null,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh(['kelurahan.kecamatan', 'riwayatStatus']);
        });
    }

    /**
     * Selesaikan pekerjaan oleh pekerja wilayah (BR-09: wajib foto bukti dan catatan).
     */
    public function selesaikanPekerjaan(
        Pengaduan $pengaduan,
        User $pekerja,
        string $catatanPenyelesaian,
        UploadedFile $fotoBukti
    ): Pengaduan {
        $this->pastikanPekerjaAktif($pekerja);

        $catatanBersih = trim($catatanPenyelesaian);
        if ($catatanBersih === '') {
            throw ValidationException::withMessages([
                'catatan_penyelesaian' => 'Catatan penyelesaian wajib diisi (BR-09).',
            ]);
        }

        $pathFoto = null;

        try {
            return DB::transaction(function () use ($pengaduan, $pekerja, $catatanBersih, $fotoBukti, &$pathFoto): Pengaduan {
                $locked = Pengaduan::query()
                    ->where('id_pengaduan', $pengaduan->id_pengaduan)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanTiketMilikKelurahanPekerja($locked, $pekerja);

                if ($locked->id_pekerja !== null && (int) $locked->id_pekerja !== (int) $pekerja->id_user) {
                    throw new DomainException('Tiket ini sedang ditangani oleh pekerja lain di kelurahan Anda.');
                }

                $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_MENUNGGU_KONFIRMASI);

                $pathFoto = $fotoBukti->store('pengaduan/tindakan', 'public');
                $statusSebelumnya = $locked->status_terkini;

                $locked->update([
                    'id_pekerja' => $pekerja->id_user,
                    'status_terkini' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
                ]);

                RiwayatStatus::create([
                    'id_pengaduan' => $locked->id_pengaduan,
                    'id_aktor' => $pekerja->id_user,
                    'status_sebelumnya' => $statusSebelumnya,
                    'status_baru' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
                    'catatan_tindakan' => $catatanBersih,
                    'foto_bukti_tindakan' => $pathFoto,
                    'waktu_perubahan' => now('Asia/Jakarta'),
                ]);

                return $locked->fresh(['kelurahan.kecamatan', 'pekerja', 'riwayatStatus']);
            });
        } catch (Throwable $e) {
            if ($pathFoto !== null && Storage::disk('public')->exists($pathFoto)) {
                Storage::disk('public')->delete($pathFoto);
            }

            throw $e;
        }
    }

    private function pastikanPekerjaAktif(User $pekerja): void
    {
        if (! $pekerja->isPekerja() || ! $pekerja->isAktif() || $pekerja->id_kelurahan === null) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya pekerja wilayah aktif yang memiliki penempatan kelurahan yang dapat memproses tiket.',
            ]);
        }
    }

    private function pastikanTiketMilikKelurahanPekerja(Pengaduan $pengaduan, User $pekerja): void
    {
        if ((int) $pengaduan->id_kelurahan !== (int) $pekerja->id_kelurahan) {
            throw new DomainException('Pekerja hanya dapat memproses tiket pada kelurahan tempat tugasnya.');
        }
    }

    /**
     * Ambil waktu log status menunggu_konfirmasi terakhir untuk perhitungan 72 jam (BR-10).
     */
    public function logMenungguKonfirmasiTerakhir(Pengaduan $pengaduan): ?RiwayatStatus
    {
        return RiwayatStatus::query()
            ->where('id_pengaduan', $pengaduan->id_pengaduan)
            ->where('status_baru', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat')
            ->first();
    }

    public function waktuKonfirmasiTerakhir(Pengaduan $pengaduan): ?Carbon
    {
        $log = $this->logMenungguKonfirmasiTerakhir($pengaduan);

        return $log?->waktu_perubahan?->copy()->timezone('Asia/Jakarta');
    }

    public function batasWaktuKonfirmasi(Pengaduan $pengaduan): ?Carbon
    {
        $waktu = $this->waktuKonfirmasiTerakhir($pengaduan);

        return $waktu?->copy()->addHours(self::JAM_AUTO_CLOSE);
    }

    public function apakahLewatBatasKonfirmasi(Pengaduan $pengaduan, ?Carbon $sekarang = null): bool
    {
        $batas = $this->batasWaktuKonfirmasi($pengaduan);
        if ($batas === null) {
            return false;
        }

        $now = ($sekarang ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');

        return $batas->lessThanOrEqualTo($now);
    }

    /**
     * Konfirmasi selesai beserta rating 1-5 oleh warga (menunggu_konfirmasi -> selesai).
     */
    public function konfirmasiSelesai(
        Pengaduan $pengaduan,
        User $warga,
        int $rating,
        ?string $catatan = null
    ): Pengaduan {
        $this->pastikanWargaAktif($warga);

        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages([
                'rating_warga' => 'Rating kepuasan wajib diisi antara 1 sampai 5 bintang.',
            ]);
        }

        return DB::transaction(function () use ($pengaduan, $warga, $rating, $catatan): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanTiketMilikWarga($locked, $warga);
            $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_SELESAI);

            if ($this->apakahLewatBatasKonfirmasi($locked)) {
                throw ValidationException::withMessages([
                    'umum' => 'Batas waktu konfirmasi 72 jam telah berakhir (BR-10). Tiket akan ditutup otomatis oleh sistem tanpa rating.',
                ]);
            }

            $statusSebelumnya = $locked->status_terkini;
            $catatanBersih = $catatan !== null ? trim($catatan) : '';
            $catatanFinal = "Konfirmasi selesai oleh warga dengan rating {$rating}/5.";
            if ($catatanBersih !== '') {
                $catatanFinal .= " Catatan: {$catatanBersih}";
            }

            $locked->update([
                'status_terkini' => Pengaduan::STATUS_SELESAI,
                'rating_warga' => $rating,
            ]);

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $warga->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => Pengaduan::STATUS_SELESAI,
                'catatan_tindakan' => $catatanFinal,
                'foto_bukti_tindakan' => null,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh(['kelurahan.kecamatan', 'pekerja', 'riwayatStatus']);
        });
    }

    /**
     * Reopen tiket oleh warga dengan alasan (BR-10: maksimal 2 kali dalam jendela 72 jam).
     */
    public function reopenPengaduan(Pengaduan $pengaduan, User $warga, string $alasan): Pengaduan
    {
        $this->pastikanWargaAktif($warga);

        $alasanBersih = trim($alasan);
        if ($alasanBersih === '') {
            throw ValidationException::withMessages([
                'alasan_reopen' => 'Alasan reopen wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($pengaduan, $warga, $alasanBersih): Pengaduan {
            $locked = Pengaduan::query()
                ->where('id_pengaduan', $pengaduan->id_pengaduan)
                ->lockForUpdate()
                ->firstOrFail();

            $this->pastikanTiketMilikWarga($locked, $warga);
            $this->validasiTransisiStatus($locked->status_terkini, Pengaduan::STATUS_DIPROSES);

            if ($locked->jumlah_reopen >= self::BATAS_REOPEN) {
                throw ValidationException::withMessages([
                    'alasan_reopen' => 'Batas maksimal reopen (2 kali) sudah tercapai (BR-10). Anda hanya dapat melakukan konfirmasi selesai.',
                ]);
            }

            if ($this->apakahLewatBatasKonfirmasi($locked)) {
                throw ValidationException::withMessages([
                    'alasan_reopen' => 'Batas waktu 72 jam untuk mengajukan reopen telah berakhir (BR-10).',
                ]);
            }

            $statusSebelumnya = $locked->status_terkini;
            $reopenKe = $locked->jumlah_reopen + 1;

            $locked->update([
                'status_terkini' => Pengaduan::STATUS_DIPROSES,
                'jumlah_reopen' => $reopenKe,
            ]);

            RiwayatStatus::create([
                'id_pengaduan' => $locked->id_pengaduan,
                'id_aktor' => $warga->id_user,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => Pengaduan::STATUS_DIPROSES,
                'catatan_tindakan' => "[REOPEN #{$reopenKe}] {$alasanBersih}",
                'foto_bukti_tindakan' => null,
                'waktu_perubahan' => now('Asia/Jakarta'),
            ]);

            return $locked->fresh(['kelurahan.kecamatan', 'pekerja', 'riwayatStatus']);
        });
    }

    /**
     * Tutup otomatis tiket berstatus menunggu_konfirmasi yang melewati 72 jam dari log menunggu_konfirmasi terakhir (BR-10).
     */
    public function autoCloseKadaluarsa(): int
    {
        $sekarang = now('Asia/Jakarta');
        $batas = $sekarang->copy()->subHours(self::JAM_AUTO_CLOSE);

        $kandidatIds = Pengaduan::query()
            ->where('status_terkini', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            ->pluck('id_pengaduan');

        $jumlahDitutup = 0;

        foreach ($kandidatIds as $idPengaduan) {
            $berhasil = DB::transaction(function () use ($idPengaduan, $batas, $sekarang): bool {
                $locked = Pengaduan::query()
                    ->where('id_pengaduan', $idPengaduan)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || $locked->status_terkini !== Pengaduan::STATUS_MENUNGGU_KONFIRMASI) {
                    return false;
                }

                $logTerakhir = $this->logMenungguKonfirmasiTerakhir($locked);
                if (! $logTerakhir || ! $logTerakhir->waktu_perubahan) {
                    return false;
                }

                $waktuLog = $logTerakhir->waktu_perubahan->copy()->timezone('Asia/Jakarta');
                if ($waktuLog->greaterThan($batas)) {
                    return false;
                }

                $statusSebelumnya = $locked->status_terkini;
                $this->validasiTransisiStatus($statusSebelumnya, Pengaduan::STATUS_SELESAI);

                $locked->update([
                    'status_terkini' => Pengaduan::STATUS_SELESAI,
                    'rating_warga' => null,
                ]);

                RiwayatStatus::create([
                    'id_pengaduan' => $locked->id_pengaduan,
                    'id_aktor' => null,
                    'status_sebelumnya' => $statusSebelumnya,
                    'status_baru' => Pengaduan::STATUS_SELESAI,
                    'catatan_tindakan' => 'Ditutup otomatis oleh sistem karena melewati batas waktu konfirmasi 72 jam (tanpa rating).',
                    'foto_bukti_tindakan' => null,
                    'waktu_perubahan' => $sekarang,
                ]);

                return true;
            });

            if ($berhasil) {
                $jumlahDitutup++;
            }
        }

        return $jumlahDitutup;
    }

    private function pastikanWargaAktif(User $warga): void
    {
        if (! $warga->isWarga() || ! $warga->isAktif()) {
            throw ValidationException::withMessages([
                'umum' => 'Hanya akun warga aktif yang dapat melakukan tindakan ini.',
            ]);
        }
    }

    private function pastikanTiketMilikWarga(Pengaduan $pengaduan, User $warga): void
    {
        if ((int) $pengaduan->id_warga !== (int) $warga->id_user) {
            throw new DomainException('Anda tidak berhak memproses tiket milik warga lain.');
        }
    }

    public function validasiTransisiStatus(?string $statusSebelumnya, string $statusBaru): void
    {
        $key = $statusSebelumnya ?? '';
        $diizinkan = self::TRANSISI_DIIZINKAN[$key] ?? [];

        if (! in_array($statusBaru, $diizinkan, true)) {
            $labelAsal = Pengaduan::labelStatus($statusSebelumnya);
            $labelTujuan = Pengaduan::labelStatus($statusBaru);

            throw new DomainException("Transisi status dari {$labelAsal} ke {$labelTujuan} tidak diizinkan.");
        }
    }
}

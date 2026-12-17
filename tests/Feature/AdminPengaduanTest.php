<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\TagMasalah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPengaduanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $warga;
    private User $pekerjaTanjungSari;
    private Kelurahan $tanjungSari;
    private Kelurahan $karangAsih;
    private Kategori $kategori;
    private TagMasalah $tag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->warga = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->pekerjaTanjungSari = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $this->tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->karangAsih = Kelurahan::where('nama_kelurahan', 'Karang Asih')->firstOrFail();
        $this->kategori = Kategori::firstOrFail();
        $this->tag = TagMasalah::firstOrFail();
    }

    private function buatTiket(array $override = []): Pengaduan
    {
        $tiket = Pengaduan::create(array_merge([
            'nomor_tiket' => 'ADU-2026-'.str_pad((string) random_int(100, 999), 4, '0', STR_PAD_LEFT),
            'id_warga' => $this->warga->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori->id_kategori,
            'id_pekerja' => null,
            'judul_pengaduan' => 'Drainase tersumbat lumpur',
            'deskripsi_aduan' => 'Air meluap ke jalan ketika hujan turun deras.',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 20',
            'foto_bukti_awal' => 'pengaduan/awal/demo.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ], $override));

        $tiket->tags()->sync([$this->tag->id_tag]);

        return $tiket;
    }

    public function test_antrean_verifikasi_admin_detail_tiket_dan_koreksi_kelurahan(): void
    {
        $tiketMenunggu = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0001',
            'id_kelurahan' => $this->karangAsih->id_kelurahan,
            'judul_pengaduan' => 'Lampu jalan mati di Karang Asih',
        ]);
        $tiketSelesai = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0002',
            'judul_pengaduan' => 'Sudah beres',
            'status_terkini' => Pengaduan::STATUS_SELESAI,
        ]);

        $this->actingAs($this->admin);

        // Antrean default menampilkan status menunggu_verifikasi saja
        $this->get(route('admin.pengaduan.index'))
            ->assertOk()
            ->assertSee('ADU-2026-0001')
            ->assertDontSee('ADU-2026-0002');

        // Filter semua menampilkan keduanya
        $this->get(route('admin.pengaduan.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee('ADU-2026-0001')
            ->assertSee('ADU-2026-0002');

        // Detail tiket terender
        $this->get(route('admin.pengaduan.show', $tiketMenunggu))
            ->assertOk()
            ->assertSee('Lampu jalan mati di Karang Asih')
            ->assertSee('Karang Asih');

        // Koreksi kelurahan berhasil ke Tanjung Sari
        $this->patch(route('admin.pengaduan.koreksi-kelurahan', $tiketMenunggu), [
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
        ])->assertRedirect(route('admin.pengaduan.show', $tiketMenunggu));

        $this->assertSame($this->tanjungSari->id_kelurahan, $tiketMenunggu->fresh()->id_kelurahan);
    }

    public function test_br06_disposisi_ditolak_jika_kelurahan_nonaktif_atau_tidak_punya_pekerja_aktif(): void
    {
        $tiket = $this->buatTiket(['id_kelurahan' => $this->karangAsih->id_kelurahan]);
        $this->actingAs($this->admin);

        // 1. Karang Asih tidak punya pekerja aktif -> ditolak BR-06
        $respTanpaPekerja = $this->from(route('admin.pengaduan.show', $tiket))
            ->post(route('admin.pengaduan.disposisi', $tiket), [
                'id_kelurahan' => $this->karangAsih->id_kelurahan,
            ]);

        $respTanpaPekerja->assertSessionHasErrors(['id_kelurahan']);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $tiket->fresh()->status_terkini);

        // 2. Kelurahan Tanjung Sari jika semua pekerjanya dinonaktifkan -> ditolak BR-06
        $this->pekerjaTanjungSari->update(['status_akun' => User::STATUS_NONAKTIF]);
        $respPekerjaNonaktif = $this->from(route('admin.pengaduan.show', $tiket))
            ->post(route('admin.pengaduan.disposisi', $tiket), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ]);
        $respPekerjaNonaktif->assertSessionHasErrors(['id_kelurahan']);

        // 3. Pekerja aktif kembali, tapi kelurahan atau kecamatan dinonaktifkan -> ditolak BR-06
        $this->pekerjaTanjungSari->update(['status_akun' => User::STATUS_AKTIF]);
        $this->tanjungSari->update(['status_aktif' => Kelurahan::STATUS_NONAKTIF]);

        $respKelNonaktif = $this->from(route('admin.pengaduan.show', $tiket))
            ->post(route('admin.pengaduan.disposisi', $tiket), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ]);
        $respKelNonaktif->assertSessionHasErrors(['id_kelurahan']);

        // 4. Kecamatan nonaktif -> ditolak BR-06
        $this->tanjungSari->update(['status_aktif' => Kelurahan::STATUS_AKTIF]);
        Kecamatan::where('id_kecamatan', $this->tanjungSari->id_kecamatan)
            ->update(['status_aktif' => Kecamatan::STATUS_NONAKTIF]);

        $respKecNonaktif = $this->from(route('admin.pengaduan.show', $tiket))
            ->post(route('admin.pengaduan.disposisi', $tiket), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ]);
        $respKecNonaktif->assertSessionHasErrors(['id_kelurahan']);
    }

    public function test_br07_disposisi_ditolak_jika_kuota_tiket_aktif_penuh_dan_berhasil_jika_tersedia(): void
    {
        $this->tanjungSari->update(['kuota_tiket_aktif' => 2]);

        // 1 didisposisikan + 1 diproses = 2 (penuh), 1 menunggu_konfirmasi & 1 selesai TIDAK dihitung beban kuota
        $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0010',
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
        ]);
        $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0011',
            'status_terkini' => Pengaduan::STATUS_DIPROSES,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
        ]);
        $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0012',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
        ]);
        $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0013',
            'status_terkini' => Pengaduan::STATUS_SELESAI,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
        ]);

        $tiketBaru = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0014',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $this->actingAs($this->admin);

        // Kuota penuh (2/2) -> ditolak BR-07
        $ditolak = $this->from(route('admin.pengaduan.show', $tiketBaru))
            ->post(route('admin.pengaduan.disposisi', $tiketBaru), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ]);
        $ditolak->assertSessionHasErrors(['id_kelurahan']);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $tiketBaru->fresh()->status_terkini);

        // Naikkan kuota menjadi 3 -> disposisi berhasil + mencatat riwayat_status
        $this->tanjungSari->update(['kuota_tiket_aktif' => 3]);
        $berhasil = $this->post(route('admin.pengaduan.disposisi', $tiketBaru), [
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'catatan_disposisi' => 'Segera periksa lokasi hari ini.',
        ]);

        $berhasil->assertRedirect(route('admin.pengaduan.show', $tiketBaru));
        $tiketBaru->refresh();
        $this->assertSame(Pengaduan::STATUS_DIDISPOSISIKAN, $tiketBaru->status_terkini);
        $this->assertSame($this->pekerjaTanjungSari->id_user, $tiketBaru->id_pekerja);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiketBaru->id_pengaduan,
            'id_aktor' => $this->admin->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
            'status_baru' => Pengaduan::STATUS_DIDISPOSISIKAN,
            'catatan_tindakan' => 'Segera periksa lokasi hari ini.',
        ]);
    }

    public function test_br05_penolakan_wajib_minimal_20_karakter_dan_bersifat_final(): void
    {
        $tiket = $this->buatTiket(['nomor_tiket' => 'ADU-2026-0020']);
        $this->actingAs($this->admin);

        // Alasan kurang dari 20 karakter (termasuk spasi) -> ditolak validasi
        $pendek = $this->from(route('admin.pengaduan.show', $tiket))
            ->post(route('admin.pengaduan.tolak', $tiket), [
                'alasan_penolakan' => '   Tidak valid   ',
            ]);
        $pendek->assertSessionHasErrors(['alasan_penolakan']);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $tiket->fresh()->status_terkini);

        // Alasan >= 20 karakter -> berhasil ditolak
        $alasan = 'Laporan berada di luar wewenang Pemerintah Kota Nusantara Jaya.';
        $sukses = $this->post(route('admin.pengaduan.tolak', $tiket), [
            'alasan_penolakan' => $alasan,
        ]);
        $sukses->assertRedirect(route('admin.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_DITOLAK, $tiket->status_terkini);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiket->id_pengaduan,
            'id_aktor' => $this->admin->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
            'status_baru' => Pengaduan::STATUS_DITOLAK,
            'catatan_tindakan' => $alasan,
        ]);

        // Tiket yang sudah ditolak tidak bisa didisposisikan
        $this->post(route('admin.pengaduan.disposisi', $tiket), [
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
        ])->assertRedirect(route('admin.pengaduan.show', $tiket))
            ->assertSessionHas('error');
    }

    public function test_dashboard_admin_menampilkan_ringkasan_status_dan_beban_kelurahan_serta_proteksi_role(): void
    {
        $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0030',
            'status_terkini' => Pengaduan::STATUS_DIPROSES,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Jumlah Tiket per Status')
            ->assertSee('Beban Tiket Aktif Tiap Kelurahan')
            ->assertSee('Tanjung Sari')
            ->assertSee('1 / 15')
            ->assertSee('0 pekerja (BR-06)');

        // Warga & pekerja wilayah tidak bisa mengakses halaman verifikasi admin
        $tiket = Pengaduan::firstOrFail();
        $this->actingAs($this->warga)->get(route('admin.pengaduan.index'))->assertForbidden();
        $this->actingAs($this->pekerjaTanjungSari)
            ->post(route('admin.pengaduan.disposisi', $tiket), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ])->assertForbidden();
    }
}

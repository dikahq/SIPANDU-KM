<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\RiwayatStatus;
use App\Models\TagMasalah;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WargaKonfirmasiAutoCloseTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;
    private User $pekerja;
    private Kelurahan $tanjungSari;
    private Kategori $kategori;
    private TagMasalah $tag;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();

        $this->warga = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->pekerja = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $this->tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->kategori = Kategori::firstOrFail();
        $this->tag = TagMasalah::firstOrFail();
    }

    private function fakePng(string $name = 'bukti.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function buatTiketMenungguKonfirmasi(string $nomorTiket, ?\Carbon\Carbon $waktuLog = null): Pengaduan
    {
        $waktu = $waktuLog ?? now('Asia/Jakarta');

        $tiket = Pengaduan::create([
            'nomor_tiket' => $nomorTiket,
            'id_warga' => $this->warga->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori->id_kategori,
            'id_pekerja' => $this->pekerja->id_user,
            'judul_pengaduan' => "Tiket Uji {$nomorTiket}",
            'deskripsi_aduan' => 'Deskripsi uji tahap 7.',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 9',
            'foto_bukti_awal' => 'pengaduan/awal/demo.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
        ]);
        $tiket->tags()->sync([$this->tag->id_tag]);

        RiwayatStatus::create([
            'id_pengaduan' => $tiket->id_pengaduan,
            'id_aktor' => $this->pekerja->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_DIPROSES,
            'status_baru' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'catatan_tindakan' => 'Pekerjaan selesai dilaksanakan.',
            'foto_bukti_tindakan' => 'pengaduan/tindakan/demo.png',
            'waktu_perubahan' => $waktu,
        ]);

        return $tiket;
    }

    public function test_dashboard_warga_menampilkan_penanda_tiket_menunggu_konfirmasi(): void
    {
        $tiket = $this->buatTiketMenungguKonfirmasi('ADU-2026-0701');

        $this->actingAs($this->warga)
            ->get(route('warga.dashboard'))
            ->assertOk()
            ->assertSee('Tiket Menunggu Konfirmasi Anda')
            ->assertSee($tiket->nomor_tiket)
            ->assertSee('Konfirmasi / Reopen');
    }

    public function test_warga_konfirmasi_selesai_wajib_rating_1_sampai_5_dan_simpan_riwayat(): void
    {
        $tiket = $this->buatTiketMenungguKonfirmasi('ADU-2026-0702');
        $this->actingAs($this->warga);

        // Rating di luar 1-5 atau kosong ditolak
        $this->from(route('warga.pengaduan.show', $tiket))
            ->post(route('warga.pengaduan.konfirmasi-selesai', $tiket), [
                'rating_warga' => 6,
            ])
            ->assertSessionHasErrors(['rating_warga']);

        $this->from(route('warga.pengaduan.show', $tiket))
            ->post(route('warga.pengaduan.konfirmasi-selesai', $tiket), [])
            ->assertSessionHasErrors(['rating_warga']);

        // Rating valid 1-5 berhasil
        $this->post(route('warga.pengaduan.konfirmasi-selesai', $tiket), [
            'rating_warga' => 5,
            'catatan_konfirmasi' => 'Jalan sudah mulus dan rapi kembali.',
        ])->assertRedirect(route('warga.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_SELESAI, $tiket->status_terkini);
        $this->assertSame(5, $tiket->rating_warga);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiket->id_pengaduan,
            'id_aktor' => $this->warga->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'status_baru' => Pengaduan::STATUS_SELESAI,
        ]);
    }

    public function test_reopen_dengan_alasan_maksimal_2_kali_lalu_hanya_bisa_konfirmasi(): void
    {
        $tiket = $this->buatTiketMenungguKonfirmasi('ADU-2026-0703');

        // Reopen ke-1 tanpa alasan ditolak
        $this->actingAs($this->warga)
            ->from(route('warga.pengaduan.show', $tiket))
            ->post(route('warga.pengaduan.reopen', $tiket), ['alasan_reopen' => 'Pendek'])
            ->assertSessionHasErrors(['alasan_reopen']);

        // Reopen ke-1 berhasil -> status kembali ke diproses, jumlah_reopen = 1
        $this->actingAs($this->warga)
            ->post(route('warga.pengaduan.reopen', $tiket), [
                'alasan_reopen' => 'Tambalan aspal masih bergelombang di bagian tengah.',
            ])->assertRedirect(route('warga.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiket->status_terkini);
        $this->assertSame(1, $tiket->jumlah_reopen);

        // Pekerja selesaikan lagi -> menunggu_konfirmasi
        $this->actingAs($this->pekerja)
            ->post(route('pekerja.pengaduan.selesaikan', $tiket), [
                'catatan_penyelesaian' => 'Perataan ulang sudah dilakukan.',
                'foto_bukti_tindakan' => $this->fakePng('revisi-1.png'),
            ])->assertRedirect();

        // Reopen ke-2 berhasil -> status diproses, jumlah_reopen = 2
        $this->actingAs($this->warga)
            ->post(route('warga.pengaduan.reopen', $tiket), [
                'alasan_reopen' => 'Bagian pinggir saluran masih tergenang air.',
            ])->assertRedirect(route('warga.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiket->status_terkini);
        $this->assertSame(2, $tiket->jumlah_reopen);

        // Pekerja selesaikan lagi -> menunggu_konfirmasi
        $this->actingAs($this->pekerja)
            ->post(route('pekerja.pengaduan.selesaikan', $tiket), [
                'catatan_penyelesaian' => 'Saluran pinggir jalan sudah dibersihkan total.',
                'foto_bukti_tindakan' => $this->fakePng('revisi-2.png'),
            ])->assertRedirect();

        // Halaman detail menampilkan info batas maksimal reopen tercapai
        $this->actingAs($this->warga)
            ->get(route('warga.pengaduan.show', $tiket))
            ->assertOk()
            ->assertSee('Batas maksimal reopen');

        // Reopen ke-3 ditolak (BR-10)
        $this->actingAs($this->warga)
            ->from(route('warga.pengaduan.show', $tiket))
            ->post(route('warga.pengaduan.reopen', $tiket), [
                'alasan_reopen' => 'Mencoba reopen ketiga kalinya.',
            ])->assertSessionHasErrors(['alasan_reopen']);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_KONFIRMASI, $tiket->fresh()->status_terkini);

        // Setelah 2x reopen tetap bisa konfirmasi selesai + rating
        $this->actingAs($this->warga)
            ->post(route('warga.pengaduan.konfirmasi-selesai', $tiket), [
                'rating_warga' => 4,
            ])->assertRedirect(route('warga.pengaduan.show', $tiket));

        $this->assertSame(Pengaduan::STATUS_SELESAI, $tiket->fresh()->status_terkini);
        $this->assertSame(4, $tiket->fresh()->rating_warga);
    }

    public function test_command_auto_close_menutup_tiket_lewat_72_jam_dari_log_menunggu_konfirmasi_terakhir(): void
    {
        $sekarang = now('Asia/Jakarta');

        // Tiket A: log menunggu_konfirmasi sudah 73 jam -> harus ditutup otomatis tanpa rating
        $tiketKadaluarsa = $this->buatTiketMenungguKonfirmasi('ADU-2026-0710', $sekarang->copy()->subHours(73));

        // Tiket B: log menunggu_konfirmasi masih 71 jam -> belum ditutup
        $tiketMasihAktif = $this->buatTiketMenungguKonfirmasi('ADU-2026-0711', $sekarang->copy()->subHours(71));

        // Tiket C: pernah menunggu_konfirmasi 100 jam lalu, lalu reopen, lalu menunggu_konfirmasi TERAKHIR 10 jam lalu -> TIDAK boleh ditutup
        $tiketReopenBaru = $this->buatTiketMenungguKonfirmasi('ADU-2026-0712', $sekarang->copy()->subHours(100));
        RiwayatStatus::create([
            'id_pengaduan' => $tiketReopenBaru->id_pengaduan,
            'id_aktor' => $this->warga->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'status_baru' => Pengaduan::STATUS_DIPROSES,
            'catatan_tindakan' => '[REOPEN #1] Perlu perbaikan ulang.',
            'waktu_perubahan' => $sekarang->copy()->subHours(50),
        ]);
        RiwayatStatus::create([
            'id_pengaduan' => $tiketReopenBaru->id_pengaduan,
            'id_aktor' => $this->pekerja->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_DIPROSES,
            'status_baru' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'catatan_tindakan' => 'Perbaikan ulang selesai.',
            'foto_bukti_tindakan' => 'pengaduan/tindakan/revisi.png',
            'waktu_perubahan' => $sekarang->copy()->subHours(10),
        ]);

        $this->artisan('pengaduan:auto-close')
            ->expectsOutputToContain('1 pengaduan')
            ->assertExitCode(0);

        $tiketKadaluarsa->refresh();
        $this->assertSame(Pengaduan::STATUS_SELESAI, $tiketKadaluarsa->status_terkini);
        $this->assertNull($tiketKadaluarsa->rating_warga);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiketKadaluarsa->id_pengaduan,
            'id_aktor' => null,
            'status_sebelumnya' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            'status_baru' => Pengaduan::STATUS_SELESAI,
        ]);

        $this->assertSame(Pengaduan::STATUS_MENUNGGU_KONFIRMASI, $tiketMasihAktif->fresh()->status_terkini);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_KONFIRMASI, $tiketReopenBaru->fresh()->status_terkini);
    }

    public function test_jadwal_command_auto_close_terdaftar_tiap_jam(): void
    {
        $events = collect(app(Schedule::class)->events());
        $event = $events->first(fn ($item) => str_contains((string) $item->command, 'pengaduan:auto-close'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
    }
}

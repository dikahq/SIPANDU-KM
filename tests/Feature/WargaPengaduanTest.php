<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\TagMasalah;
use App\Models\User;
use App\Services\PengaduanService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WargaPengaduanTest extends TestCase
{
    use RefreshDatabase;

    private User $warga1;
    private User $warga2;
    private Kecamatan $bumiIndah;
    private Kelurahan $tanjungSari;
    private Kelurahan $mekarJaya;
    private Kategori $kategoriJalan;
    private Kategori $kategoriDrainase;
    private TagMasalah $tag1;
    private TagMasalah $tag2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();

        $this->warga1 = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->warga2 = User::where('email', 'warga2@sipandu.test')->firstOrFail();
        $this->bumiIndah = Kecamatan::where('nama_kecamatan', 'Bumi Indah')->firstOrFail();
        $this->tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->mekarJaya = Kelurahan::where('nama_kelurahan', 'Mekar Jaya')->firstOrFail();
        $this->kategoriJalan = Kategori::where('nama_kategori', 'Jalan & Trotoar')->firstOrFail();
        $this->kategoriDrainase = Kategori::where('nama_kategori', 'Drainase & Banjir')->firstOrFail();
        $tags = TagMasalah::take(2)->get();
        $this->tag1 = $tags[0];
        $this->tag2 = $tags[1];
    }

    private function fakePng(string $name = 'bukti.png', int $extraBytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        if ($extraBytes > 0) {
            $png .= str_repeat('0', $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_endpoint_dropdown_kelurahan_dinamis_hanya_mengembalikan_kelurahan_aktif(): void
    {
        $this->mekarJaya->update(['status_aktif' => Kelurahan::STATUS_NONAKTIF]);

        $response = $this->actingAs($this->warga1)
            ->getJson(route('warga.kecamatan.kelurahan', $this->bumiIndah));

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['nama_kelurahan' => 'Tanjung Sari'])
            ->assertJsonMissing(['nama_kelurahan' => 'Mekar Jaya']);
    }

    public function test_warga_berhasil_membuat_pengaduan_dengan_nomor_tiket_foto_dan_riwayat_status(): void
    {
        $this->actingAs($this->warga1);

        $this->get(route('warga.pengaduan.create'))->assertOk()->assertSee('Form Pengaduan Warga');

        $response = $this->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'tags' => [$this->tag1->id_tag, $this->tag2->id_tag],
            'judul_pengaduan' => 'Jalan berlubang di depan SD',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 45',
            'deskripsi_aduan' => 'Lubang berdiameter 1 meter dan sering membuat pengendara jatuh.',
            'foto_bukti_awal' => $this->fakePng(),
        ]);

        $pengaduan = Pengaduan::firstOrFail();
        $tahun = now('Asia/Jakarta')->format('Y');
        $expectedTicket = sprintf('ADU-%s-%04d', $tahun, $pengaduan->id_pengaduan);

        $response->assertRedirect(route('warga.pengaduan.show', $pengaduan));
        $this->assertSame($expectedTicket, $pengaduan->nomor_tiket);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $pengaduan->status_terkini);
        $this->assertCount(2, $pengaduan->tags);
        $this->assertCount(1, $pengaduan->riwayatStatus);
        $this->assertNull($pengaduan->riwayatStatus->first()->status_sebelumnya);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $pengaduan->riwayatStatus->first()->status_baru);
        Storage::disk('public')->assertExists($pengaduan->foto_bukti_awal);

        // Halaman detail menampilkan nomor tiket, timeline, dan foto
        $this->get(route('warga.pengaduan.show', $pengaduan))
            ->assertOk()
            ->assertSee($expectedTicket)
            ->assertSee('Jalan berlubang di depan SD')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee($pengaduan->foto_bukti_awal);
    }

    public function test_validasi_br04_dan_minimal_satu_tag_serta_kelurahan_sesuai_kecamatan(): void
    {
        $this->actingAs($this->warga1);
        $tirtaSari = Kelurahan::where('nama_kelurahan', 'Tirta Sari')->firstOrFail();

        // Tanpa tag + kelurahan beda kecamatan + file PDF (melanggar BR-04)
        $badPdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $response = $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $tirtaSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'tags' => [],
            'judul_pengaduan' => 'Judul valid',
            'alamat_kejadian' => 'Alamat valid',
            'deskripsi_aduan' => 'Kronologi yang cukup panjang untuk validasi.',
            'foto_bukti_awal' => $badPdf,
        ]);

        $response->assertSessionHasErrors(['id_kelurahan', 'tags', 'foto_bukti_awal']);

        // Ukuran file melebihi 2 MB (> 2048 KB)
        $oversizePng = $this->fakePng('besar.png', 2150 * 1024);
        $oversizeResponse = $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'tags' => [$this->tag1->id_tag],
            'judul_pengaduan' => 'Judul valid',
            'alamat_kejadian' => 'Alamat valid',
            'deskripsi_aduan' => 'Kronologi yang cukup panjang untuk validasi.',
            'foto_bukti_awal' => $oversizePng,
        ]);

        $oversizeResponse->assertSessionHasErrors(['foto_bukti_awal']);
        $this->assertSame(0, Pengaduan::count());
    }

    public function test_br02_maksimal_3_tiket_baru_per_warga_per_hari_kalender(): void
    {
        $this->actingAs($this->warga1);

        // Tiket kemarin tidak dihitung ke kuota hari ini
        $kemarin = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0001',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'judul_pengaduan' => 'Tiket kemarin',
            'deskripsi_aduan' => 'Deskripsi tiket kemarin.',
            'alamat_kejadian' => 'Jl. Kemarin No. 1',
            'foto_bukti_awal' => 'pengaduan/awal/kemarin.png',
            'status_terkini' => Pengaduan::STATUS_SELESAI,
        ]);
        $kemarin->forceFill([
            'created_at' => now('Asia/Jakarta')->subDay(),
            'updated_at' => now('Asia/Jakarta')->subDay(),
        ])->saveQuietly();

        // Kirim 3 tiket hari ini (berbeda kategori/kelurahan agar bebas BR-03)
        $kombinasi = [
            [$this->tanjungSari->id_kelurahan, $this->kategoriJalan->id_kategori],
            [$this->tanjungSari->id_kelurahan, $this->kategoriDrainase->id_kategori],
            [$this->mekarJaya->id_kelurahan, $this->kategoriJalan->id_kategori],
        ];

        foreach ($kombinasi as $i => [$kelId, $katId]) {
            $this->post(route('warga.pengaduan.store'), [
                'id_kecamatan' => $this->bumiIndah->id_kecamatan,
                'id_kelurahan' => $kelId,
                'id_kategori' => $katId,
                'tags' => [$this->tag1->id_tag],
                'judul_pengaduan' => "Laporan Hari Ini #{$i}",
                'alamat_kejadian' => "Jl. Contoh No. {$i}",
                'deskripsi_aduan' => 'Kronologi laporan uji batas harian warga.',
                'foto_bukti_awal' => $this->fakePng("foto-{$i}.png"),
            ])->assertRedirect();
        }

        // Tiket ke-4 pada hari yang sama harus ditolak dan tidak menyimpan file baru
        $filesBefore = Storage::disk('public')->allFiles('pengaduan/awal');
        $keempat = $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->mekarJaya->id_kelurahan,
            'id_kategori' => $this->kategoriDrainase->id_kategori,
            'tags' => [$this->tag1->id_tag],
            'judul_pengaduan' => 'Laporan ke-4 hari ini',
            'alamat_kejadian' => 'Jl. Contoh No. 4',
            'deskripsi_aduan' => 'Seharusnya ditolak karena melampaui batas BR-02.',
            'foto_bukti_awal' => $this->fakePng('foto-4.png'),
        ]);

        $keempat->assertSessionHasErrors(['umum']);
        $this->assertSame(4, Pengaduan::count()); // 1 kemarin + 3 hari ini
        $this->assertSame($filesBefore, Storage::disk('public')->allFiles('pengaduan/awal'));
    }

    public function test_br03_peringatan_duplikat_7_hari_dan_izinkan_setelah_konfirmasi(): void
    {
        $existing = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0077',
            'id_warga' => $this->warga2->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'judul_pengaduan' => 'Aspal mengelupas',
            'deskripsi_aduan' => 'Aspal rusak parah sepanjang 10 meter.',
            'alamat_kejadian' => 'Jl. Tanjung Sari Raya',
            'foto_bukti_awal' => 'pengaduan/awal/existing.png',
            'status_terkini' => Pengaduan::STATUS_DIPROSES,
        ]);

        $this->actingAs($this->warga1);

        // Endpoint cek-duplikat mendeteksi nomor tiket aktif
        $this->getJson(route('warga.pengaduan.cek-duplikat', [
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
        ]))
            ->assertOk()
            ->assertJson([
                'ada_duplikat' => true,
            ])
            ->assertJsonFragment(['nomor_tiket' => $existing->nomor_tiket]);

        // Tanpa konfirmasi_duplikat -> ditolak dengan peringatan berisi nomor tiket
        $tanpaKonfirmasi = $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'tags' => [$this->tag1->id_tag],
            'judul_pengaduan' => 'Laporan jalan berlubang lagi',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 88',
            'deskripsi_aduan' => 'Lubang di titik yang berdekatan.',
            'foto_bukti_awal' => $this->fakePng(),
        ]);

        $tanpaKonfirmasi->assertSessionHasErrors(['konfirmasi_duplikat']);
        $errors = session('errors')->get('konfirmasi_duplikat');
        $this->assertStringContainsString('ADU-2026-0077', $errors[0]);

        // Setelah konfirmasi_duplikat dicentang -> berhasil terkirim
        $denganKonfirmasi = $this->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'tags' => [$this->tag1->id_tag],
            'judul_pengaduan' => 'Laporan jalan berlubang lagi',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 88',
            'deskripsi_aduan' => 'Lubang di titik yang berdekatan.',
            'foto_bukti_awal' => $this->fakePng(),
            'konfirmasi_duplikat' => '1',
        ]);

        $baru = Pengaduan::where('id_warga', $this->warga1->id_user)->firstOrFail();
        $denganKonfirmasi->assertRedirect(route('warga.pengaduan.show', $baru));
    }

    public function test_daftar_tiket_saya_filter_status_dan_policy_kepemilikan_warga(): void
    {
        $tiketWarga1A = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0101',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'judul_pengaduan' => 'Tiket Satu Menunggu',
            'deskripsi_aduan' => 'Kronologi tiket satu.',
            'alamat_kejadian' => 'Jl. Satu No. 1',
            'foto_bukti_awal' => 'pengaduan/awal/1.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $tiketWarga1B = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0102',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->mekarJaya->id_kelurahan,
            'id_kategori' => $this->kategoriDrainase->id_kategori,
            'judul_pengaduan' => 'Tiket Dua Selesai',
            'deskripsi_aduan' => 'Kronologi tiket dua.',
            'alamat_kejadian' => 'Jl. Dua No. 2',
            'foto_bukti_awal' => 'pengaduan/awal/2.png',
            'status_terkini' => Pengaduan::STATUS_SELESAI,
        ]);

        $tiketWarga2 = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0103',
            'id_warga' => $this->warga2->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'judul_pengaduan' => 'Tiket Rahasia Warga Dua',
            'deskripsi_aduan' => 'Kronologi warga dua.',
            'alamat_kejadian' => 'Jl. Tiga No. 3',
            'foto_bukti_awal' => 'pengaduan/awal/3.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $this->actingAs($this->warga1);

        // Hanya lihat tiket milik sendiri
        $this->get(route('warga.pengaduan.index'))
            ->assertOk()
            ->assertSee('ADU-2026-0101')
            ->assertSee('ADU-2026-0102')
            ->assertDontSee('ADU-2026-0103');

        // Filter status bekerja
        $this->get(route('warga.pengaduan.index', ['status' => Pengaduan::STATUS_SELESAI]))
            ->assertOk()
            ->assertSee('ADU-2026-0102')
            ->assertDontSee('ADU-2026-0101');

        // Policy menolak detail tiket milik warga lain
        $this->get(route('warga.pengaduan.show', $tiketWarga2))->assertForbidden();

        // Admin atau pekerja tidak bisa membuka form buat pengaduan warga
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->actingAs($admin)->get(route('warga.pengaduan.create'))->assertForbidden();
    }

    public function test_pengaduan_service_menolak_transisi_status_yang_tidak_valid(): void
    {
        $tiket = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0200',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategoriJalan->id_kategori,
            'judul_pengaduan' => 'Uji Transisi',
            'deskripsi_aduan' => 'Uji aturan transisi status PengaduanService.',
            'alamat_kejadian' => 'Jl. Uji No. 1',
            'foto_bukti_awal' => 'pengaduan/awal/uji.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $service = app(PengaduanService::class);

        $this->expectException(DomainException::class);
        $service->ubahStatus($tiket, Pengaduan::STATUS_SELESAI, $this->warga1, 'Melompati alur');
    }
}

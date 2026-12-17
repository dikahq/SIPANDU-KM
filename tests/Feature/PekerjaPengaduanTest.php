<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\TagMasalah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PekerjaPengaduanTest extends TestCase
{
    use RefreshDatabase;

    private User $pekerjaTanjungSari;
    private User $pekerjaMekarJaya;
    private User $warga;
    private Kelurahan $tanjungSari;
    private Kelurahan $mekarJaya;
    private Kategori $kategori;
    private TagMasalah $tag;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();

        $this->pekerjaTanjungSari = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $this->pekerjaMekarJaya = User::where('email', 'pekerja.mekarjaya@sipandu.test')->firstOrFail();
        $this->warga = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->mekarJaya = Kelurahan::where('nama_kelurahan', 'Mekar Jaya')->firstOrFail();
        $this->kategori = Kategori::firstOrFail();
        $this->tag = TagMasalah::firstOrFail();
    }

    private function fakePng(string $name = 'bukti-selesai.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function buatTiket(array $override = []): Pengaduan
    {
        $tiket = Pengaduan::create(array_merge([
            'nomor_tiket' => 'ADU-2026-'.str_pad((string) random_int(100, 999), 4, '0', STR_PAD_LEFT),
            'id_warga' => $this->warga->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori->id_kategori,
            'id_pekerja' => null,
            'judul_pengaduan' => 'Perbaikan jalan lingkungan',
            'deskripsi_aduan' => 'Jalan berlubang cukup dalam di depan balai warga.',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 11',
            'foto_bukti_awal' => 'pengaduan/awal/demo.png',
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ], $override));

        $tiket->tags()->sync([$this->tag->id_tag]);

        return $tiket;
    }

    public function test_dashboard_pekerja_hanya_menampilkan_tiket_kelurahannya_dan_policy_blokir_kelurahan_lain(): void
    {
        $tiketTs = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0401',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ]);

        $tiketTsMenungguVerifikasi = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0402',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $tiketMj = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0403',
            'id_kelurahan' => $this->mekarJaya->id_kelurahan,
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ]);

        $this->actingAs($this->pekerjaTanjungSari);

        $this->get(route('pekerja.dashboard'))
            ->assertOk()
            ->assertSee('ADU-2026-0401')
            ->assertDontSee('ADU-2026-0402')
            ->assertDontSee('ADU-2026-0403');

        $this->get(route('pekerja.pengaduan.show', $tiketTs))->assertOk();
        $this->get(route('pekerja.pengaduan.show', $tiketTsMenungguVerifikasi))->assertForbidden();
        $this->get(route('pekerja.pengaduan.show', $tiketMj))->assertForbidden();
        $this->post(route('pekerja.pengaduan.mulai-proses', $tiketMj))->assertForbidden();
        $this->post(route('pekerja.pengaduan.retur', $tiketMj), [
            'catatan_retur' => 'Salah wilayah',
        ])->assertForbidden();
    }

    public function test_pekerja_mulai_proses_mengisi_id_pekerja_dan_selesaikan_wajib_foto_serta_catatan_br09(): void
    {
        $tiket = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0410',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_pekerja' => null,
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ]);

        $this->actingAs($this->pekerjaTanjungSari);

        // Tidak boleh langsung selesaikan saat masih didisposisikan
        $this->from(route('pekerja.pengaduan.show', $tiket))
            ->post(route('pekerja.pengaduan.selesaikan', $tiket), [
                'catatan_penyelesaian' => 'Sudah selesai ditambal rapi.',
                'foto_bukti_tindakan' => $this->fakePng(),
            ])
            ->assertRedirect(route('pekerja.pengaduan.show', $tiket))
            ->assertSessionHas('error');

        // Mulai proses -> status diproses + id_pekerja terisi
        $this->post(route('pekerja.pengaduan.mulai-proses', $tiket), [
            'catatan_mulai' => 'Tim sedang menuju lokasi.',
        ])->assertRedirect(route('pekerja.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiket->status_terkini);
        $this->assertSame($this->pekerjaTanjungSari->id_user, $tiket->id_pekerja);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiket->id_pengaduan,
            'id_aktor' => $this->pekerjaTanjungSari->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_DIDISPOSISIKAN,
            'status_baru' => Pengaduan::STATUS_DIPROSES,
        ]);

        // BR-09: gagal jika foto bukti atau catatan kosong
        $gagalBr09 = $this->from(route('pekerja.pengaduan.show', $tiket))
            ->post(route('pekerja.pengaduan.selesaikan', $tiket), [
                'catatan_penyelesaian' => 'Pendek',
            ]);
        $gagalBr09->assertSessionHasErrors(['catatan_penyelesaian', 'foto_bukti_tindakan']);
        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiket->fresh()->status_terkini);

        // BR-09: berhasil selesaikan dengan foto bukti & catatan -> status menunggu_konfirmasi
        $this->post(route('pekerja.pengaduan.selesaikan', $tiket), [
            'catatan_penyelesaian' => 'Jalan sudah ditambal aspal dingin dan diratakan.',
            'foto_bukti_tindakan' => $this->fakePng('hasil-perbaikan.png'),
        ])->assertRedirect(route('pekerja.pengaduan.show', $tiket));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_KONFIRMASI, $tiket->status_terkini);

        $riwayatSelesai = $tiket->riwayatStatus()
            ->where('status_baru', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            ->firstOrFail();
        $this->assertNotNull($riwayatSelesai->foto_bukti_tindakan);
        $this->assertSame('Jalan sudah ditambal aspal dingin dan diratakan.', $riwayatSelesai->catatan_tindakan);
        Storage::disk('public')->assertExists($riwayatSelesai->foto_bukti_tindakan);

        // Foto bukti tindakan tampil di halaman detail pekerja, warga, dan admin
        $this->get(route('pekerja.pengaduan.show', $tiket))
            ->assertOk()
            ->assertSee($riwayatSelesai->foto_bukti_tindakan);
        $this->actingAs($this->warga)
            ->get(route('warga.pengaduan.show', $tiket))
            ->assertOk()
            ->assertSee($riwayatSelesai->foto_bukti_tindakan);
    }

    public function test_br08_retur_wajib_catatan_mengosongkan_id_pekerja_dan_tidak_ubah_kelurahan(): void
    {
        $tiket = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0420',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
            'status_terkini' => Pengaduan::STATUS_DIDISPOSISIKAN,
        ]);

        $this->actingAs($this->pekerjaTanjungSari);

        // Wajib catatan
        $this->from(route('pekerja.pengaduan.show', $tiket))
            ->post(route('pekerja.pengaduan.retur', $tiket), [
                'catatan_retur' => '   ',
            ])
            ->assertSessionHasErrors(['catatan_retur']);

        // Berhasil retur (even jika mencoba menyisipkan id_kelurahan lain, tidak mengubah kelurahan)
        $this->post(route('pekerja.pengaduan.retur', $tiket), [
            'id_kelurahan' => $this->mekarJaya->id_kelurahan,
            'catatan_retur' => 'Titik kejadian masuk wilayah Kel. Mekar Jaya di perbatasan RW 05.',
        ])->assertRedirect(route('pekerja.dashboard'));

        $tiket->refresh();
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $tiket->status_terkini);
        $this->assertNull($tiket->id_pekerja);
        $this->assertSame($this->tanjungSari->id_kelurahan, $tiket->id_kelurahan);
        $this->assertDatabaseHas('riwayat_status', [
            'id_pengaduan' => $tiket->id_pengaduan,
            'id_aktor' => $this->pekerjaTanjungSari->id_user,
            'status_sebelumnya' => Pengaduan::STATUS_DIDISPOSISIKAN,
            'status_baru' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        // Tiket yang sudah diproses tidak boleh diretur
        $tiketDiproses = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0421',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
            'status_terkini' => Pengaduan::STATUS_DIPROSES,
        ]);
        $this->post(route('pekerja.pengaduan.retur', $tiketDiproses), [
            'catatan_retur' => 'Mencoba retur saat sudah diproses.',
        ])->assertRedirect(route('pekerja.pengaduan.show', $tiketDiproses))
            ->assertSessionHas('error');
        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiketDiproses->fresh()->status_terkini);
    }

    public function test_pekerja_kedua_di_kelurahan_sama_tidak_bisa_menyelesaikan_tiket_yang_dikerjakan_rekan(): void
    {
        $rekan = User::factory()->pekerja($this->tanjungSari->id_kelurahan)->create([
            'email' => 'rekan.tanjungsari@sipandu.test',
        ]);

        $tiket = $this->buatTiket([
            'nomor_tiket' => 'ADU-2026-0430',
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
            'status_terkini' => Pengaduan::STATUS_DIPROSES,
        ]);

        $this->actingAs($rekan)
            ->post(route('pekerja.pengaduan.selesaikan', $tiket), [
                'catatan_penyelesaian' => 'Mencoba menyelesaikan tiket milik rekan.',
                'foto_bukti_tindakan' => $this->fakePng(),
            ])
            ->assertRedirect(route('pekerja.pengaduan.show', $tiket))
            ->assertSessionHas('error');

        $this->assertSame(Pengaduan::STATUS_DIPROSES, $tiket->fresh()->status_terkini);
    }
}

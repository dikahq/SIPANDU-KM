<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\RiwayatStatus;
use App\Models\TagMasalah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessRulesAndAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $warga1;
    private User $warga2;
    private User $pekerjaTanjungSari;
    private User $pekerjaMekarJaya;
    private Kecamatan $bumiIndah;
    private Kelurahan $tanjungSari;
    private Kelurahan $mekarJaya;
    private Kelurahan $karangAsih;
    private Kategori $kategori1;
    private Kategori $kategori2;
    private TagMasalah $tag;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed();

        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->warga1 = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->warga2 = User::where('email', 'warga2@sipandu.test')->firstOrFail();
        $this->pekerjaTanjungSari = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $this->pekerjaMekarJaya = User::where('email', 'pekerja.mekarjaya@sipandu.test')->firstOrFail();
        $this->bumiIndah = Kecamatan::where('nama_kecamatan', 'Bumi Indah')->firstOrFail();
        $this->tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->mekarJaya = Kelurahan::where('nama_kelurahan', 'Mekar Jaya')->firstOrFail();
        $this->karangAsih = Kelurahan::where('nama_kelurahan', 'Karang Asih')->firstOrFail();

        $kategoris = Kategori::take(2)->get();
        $this->kategori1 = $kategoris[0];
        $this->kategori2 = $kategoris[1];
        $this->tag = TagMasalah::firstOrFail();
    }

    private function fakePng(string $name = 'bukti.png', int $extraBytes = 0): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        if ($extraBytes > 0) {
            $png .= str_repeat('0', $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_br01_nik_16_digit_dan_email_harus_unik(): void
    {
        $this->from(route('register'))->post(route('register.store'), [
            'nik' => '1234567890',
            'nama_lengkap' => 'NIK Pendek',
            'email' => $this->warga1->email,
            'no_telepon' => '081234567890',
            'alamat_lengkap' => 'Jl. Uji BR-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['nik', 'email']);

        $this->from(route('register'))->post(route('register.store'), [
            'nik' => $this->warga1->nik,
            'nama_lengkap' => 'NIK Duplikat',
            'email' => 'unik@sipandu.test',
            'no_telepon' => '081234567890',
            'alamat_lengkap' => 'Jl. Uji BR-01',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['nik']);
    }

    public function test_br02_br03_br04_pembuatan_pengaduan_warga(): void
    {
        $this->actingAs($this->warga1);

        // BR-04: file non-gambar dan > 2MB ditolak
        $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Uji BR-04',
            'alamat_kejadian' => 'Jl. Uji No. 1',
            'deskripsi_aduan' => 'Kronologi uji format foto BR-04.',
            'foto_bukti_awal' => UploadedFile::fake()->create('file.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors(['foto_bukti_awal']);

        $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Uji BR-04 Besar',
            'alamat_kejadian' => 'Jl. Uji No. 2',
            'deskripsi_aduan' => 'Kronologi uji ukuran maksimal 2 MB BR-04.',
            'foto_bukti_awal' => $this->fakePng('oversize.png', 2150 * 1024),
        ])->assertSessionHasErrors(['foto_bukti_awal']);

        // BR-02: kirim 3 tiket per hari berhasil, tiket ke-1 sama kelurahan+kategori memicu BR-03 untuk tiket ke-2
        $this->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Tiket Ke-1',
            'alamat_kejadian' => 'Jl. Satu',
            'deskripsi_aduan' => 'Kronologi tiket pertama valid.',
            'foto_bukti_awal' => $this->fakePng('1.png'),
        ])->assertRedirect();

        $tiketPertama = Pengaduan::firstOrFail();

        // BR-03: kombinasi kelurahan+kategori sama dalam 7 hari -> wajib konfirmasi
        $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Tiket Ke-2 Duplikat',
            'alamat_kejadian' => 'Jl. Dua',
            'deskripsi_aduan' => 'Kronologi tiket kedua menunggu konfirmasi BR-03.',
            'foto_bukti_awal' => $this->fakePng('2.png'),
        ])->assertSessionHasErrors(['konfirmasi_duplikat']);

        // Setelah konfirmasi_duplikat dicentang -> tiket ke-2 berhasil
        $this->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Tiket Ke-2 Terkonfirmasi',
            'alamat_kejadian' => 'Jl. Dua',
            'deskripsi_aduan' => 'Kronologi tiket kedua terkonfirmasi.',
            'foto_bukti_awal' => $this->fakePng('2.png'),
            'konfirmasi_duplikat' => '1',
        ])->assertRedirect();

        // Tiket ke-3 berhasil
        $this->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->mekarJaya->id_kelurahan,
            'id_kategori' => $this->kategori2->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Tiket Ke-3',
            'alamat_kejadian' => 'Jl. Tiga',
            'deskripsi_aduan' => 'Kronologi tiket ketiga hari ini.',
            'foto_bukti_awal' => $this->fakePng('3.png'),
        ])->assertRedirect();

        // BR-02: tiket ke-4 di hari yang sama ditolak
        $this->from(route('warga.pengaduan.create'))->post(route('warga.pengaduan.store'), [
            'id_kecamatan' => $this->bumiIndah->id_kecamatan,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori2->id_kategori,
            'tags' => [$this->tag->id_tag],
            'judul_pengaduan' => 'Tiket Ke-4 Ditolak',
            'alamat_kejadian' => 'Jl. Empat',
            'deskripsi_aduan' => 'Kronologi tiket keempat melebihi batas harian.',
            'foto_bukti_awal' => $this->fakePng('4.png'),
        ])->assertSessionHasErrors(['umum']);

        $this->assertSame(3, Pengaduan::where('id_warga', $this->warga1->id_user)->count());
        $this->assertNotNull($tiketPertama->nomor_tiket);
    }

    public function test_br05_br06_br07_br08_br09_br10_siklus_penuh(): void
    {
        // Buat 2 tiket di Tanjung Sari (kuota kita set ke 1 untuk uji BR-07)
        $this->tanjungSari->update(['kuota_tiket_aktif' => 1]);

        $tiketA = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0901',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'judul_pengaduan' => 'Tiket A Siklus Penuh',
            'deskripsi_aduan' => 'Deskripsi tiket A.',
            'alamat_kejadian' => 'Jl. A No. 1',
            'foto_bukti_awal' => 'pengaduan/awal/a.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $tiketB = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0902',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->karangAsih->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'judul_pengaduan' => 'Tiket B Penolakan & Kuota',
            'deskripsi_aduan' => 'Deskripsi tiket B.',
            'alamat_kejadian' => 'Jl. B No. 2',
            'foto_bukti_awal' => 'pengaduan/awal/b.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        // BR-06: Admin gagal disposisi ke Karang Asih karena tanpa pekerja
        $this->actingAs($this->admin)
            ->from(route('admin.pengaduan.show', $tiketB))
            ->post(route('admin.pengaduan.disposisi', $tiketB), [
                'id_kelurahan' => $this->karangAsih->id_kelurahan,
            ])->assertSessionHasErrors(['id_kelurahan']);

        // Admin disposisi Tiket A ke Tanjung Sari (kuota 1/1 terpenuhi)
        $this->actingAs($this->admin)
            ->post(route('admin.pengaduan.disposisi', $tiketA), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ])->assertRedirect();

        // BR-07: Admin gagal disposisi Tiket B ke Tanjung Sari karena kuota 1/1 sudah penuh
        $this->actingAs($this->admin)
            ->from(route('admin.pengaduan.show', $tiketB))
            ->post(route('admin.pengaduan.disposisi', $tiketB), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ])->assertSessionHasErrors(['id_kelurahan']);

        // BR-05: Admin gagal tolak Tiket B dengan alasan < 20 karakter, lalu berhasil >= 20 karakter
        $this->actingAs($this->admin)
            ->from(route('admin.pengaduan.show', $tiketB))
            ->post(route('admin.pengaduan.tolak', $tiketB), [
                'alasan_penolakan' => 'Terlalu singkat',
            ])->assertSessionHasErrors(['alasan_penolakan']);

        $this->actingAs($this->admin)
            ->post(route('admin.pengaduan.tolak', $tiketB), [
                'alasan_penolakan' => 'Pengaduan tidak memenuhi syarat administratif dan bukan kewenangan kota.',
            ])->assertRedirect();
        $this->assertSame(Pengaduan::STATUS_DITOLAK, $tiketB->fresh()->status_terkini);

        // BR-08: Pekerja retur Tiket A (wajib catatan, id_pekerja menjadi null)
        $this->actingAs($this->pekerjaTanjungSari)
            ->from(route('pekerja.pengaduan.show', $tiketA))
            ->post(route('pekerja.pengaduan.retur', $tiketA), [
                'catatan_retur' => '',
            ])->assertSessionHasErrors(['catatan_retur']);

        $this->actingAs($this->pekerjaTanjungSari)
            ->post(route('pekerja.pengaduan.retur', $tiketA), [
                'catatan_retur' => 'Perlu verifikasi ulang titik koordinat kelurahan oleh admin.',
            ])->assertRedirect();
        $this->assertNull($tiketA->fresh()->id_pekerja);
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_VERIFIKASI, $tiketA->fresh()->status_terkini);

        // Admin disposisi ulang Tiket A -> Pekerja mulai proses -> Pekerja selesaikan (BR-09)
        $this->actingAs($this->admin)
            ->post(route('admin.pengaduan.disposisi', $tiketA), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ])->assertRedirect();

        $this->actingAs($this->pekerjaTanjungSari)
            ->post(route('pekerja.pengaduan.mulai-proses', $tiketA))
            ->assertRedirect();

        // BR-09: gagal tanpa foto/catatan, berhasil dengan foto + catatan
        $this->actingAs($this->pekerjaTanjungSari)
            ->from(route('pekerja.pengaduan.show', $tiketA))
            ->post(route('pekerja.pengaduan.selesaikan', $tiketA), [
                'catatan_penyelesaian' => 'Singkat',
            ])->assertSessionHasErrors(['catatan_penyelesaian', 'foto_bukti_tindakan']);

        $this->actingAs($this->pekerjaTanjungSari)
            ->post(route('pekerja.pengaduan.selesaikan', $tiketA), [
                'catatan_penyelesaian' => 'Perbaikan selesai dilakukan dengan tuntas.',
                'foto_bukti_tindakan' => $this->fakePng('tuntas.png'),
            ])->assertRedirect();
        $this->assertSame(Pengaduan::STATUS_MENUNGGU_KONFIRMASI, $tiketA->fresh()->status_terkini);

        // BR-10: lewat 72 jam -> auto-close tanpa rating (dan warga tidak bisa reopen lewat 72 jam)
        RiwayatStatus::where('id_pengaduan', $tiketA->id_pengaduan)
            ->where('status_baru', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            ->update(['waktu_perubahan' => now('Asia/Jakarta')->subHours(73)]);

        $this->actingAs($this->warga1)
            ->from(route('warga.pengaduan.show', $tiketA))
            ->post(route('warga.pengaduan.reopen', $tiketA), [
                'alasan_reopen' => 'Mencoba reopen setelah melewati 72 jam.',
            ])->assertSessionHasErrors(['alasan_reopen']);

        $this->artisan('pengaduan:auto-close')->assertExitCode(0);
        $this->assertSame(Pengaduan::STATUS_SELESAI, $tiketA->fresh()->status_terkini);
        $this->assertNull($tiketA->fresh()->rating_warga);
    }

    public function test_akses_terlarang_antar_role_antar_warga_dan_antar_kelurahan(): void
    {
        $tiketWarga1Ts = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0950',
            'id_warga' => $this->warga1->id_user,
            'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            'id_kategori' => $this->kategori1->id_kategori,
            'id_pekerja' => $this->pekerjaTanjungSari->id_user,
            'judul_pengaduan' => 'Tiket Terproteksi',
            'deskripsi_aduan' => 'Uji akses terlarang lintas role dan kelurahan.',
            'alamat_kejadian' => 'Jl. Proteksi No. 1',
            'foto_bukti_awal' => 'pengaduan/awal/proteksi.png',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
        ]);

        // 1. Warga 2 tidak boleh lihat, konfirmasi, atau reopen tiket Warga 1
        $this->actingAs($this->warga2)->get(route('warga.pengaduan.show', $tiketWarga1Ts))->assertForbidden();
        $this->actingAs($this->warga2)->post(route('warga.pengaduan.konfirmasi-selesai', $tiketWarga1Ts), [
            'rating_warga' => 1,
        ])->assertForbidden();
        $this->actingAs($this->warga2)->post(route('warga.pengaduan.reopen', $tiketWarga1Ts), [
            'alasan_reopen' => 'Bukan pemilik tiket.',
        ])->assertForbidden();

        // 2. Pekerja Mekar Jaya tidak boleh melihat atau memproses tiket Kelurahan Tanjung Sari
        $this->actingAs($this->pekerjaMekarJaya)->get(route('pekerja.pengaduan.show', $tiketWarga1Ts))->assertForbidden();
        $this->actingAs($this->pekerjaMekarJaya)->post(route('pekerja.pengaduan.mulai-proses', $tiketWarga1Ts))->assertForbidden();
        $this->actingAs($this->pekerjaMekarJaya)->post(route('pekerja.pengaduan.retur', $tiketWarga1Ts), [
            'catatan_retur' => 'Lintas kelurahan terlarang.',
        ])->assertForbidden();
        $this->actingAs($this->pekerjaMekarJaya)->post(route('pekerja.pengaduan.selesaikan', $tiketWarga1Ts), [
            'catatan_penyelesaian' => 'Lintas kelurahan terlarang.',
            'foto_bukti_tindakan' => $this->fakePng(),
        ])->assertForbidden();

        // 3. Warga & Pekerja tidak boleh mengakses rute Admin Kota
        foreach ([$this->warga1, $this->pekerjaTanjungSari] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.pengaduan.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.kecamatan.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.pengaduan.disposisi', $tiketWarga1Ts), [
                'id_kelurahan' => $this->tanjungSari->id_kelurahan,
            ])->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.pengaduan.tolak', $tiketWarga1Ts), [
                'alasan_penolakan' => 'Mencoba akses endpoint penolakan admin.',
            ])->assertForbidden();
        }

        // 4. Admin Kota tidak boleh mengakses rute Warga maupun rute Pekerja Lapangan
        $this->actingAs($this->admin)->get(route('warga.pengaduan.create'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('warga.pengaduan.konfirmasi-selesai', $tiketWarga1Ts), [
            'rating_warga' => 5,
        ])->assertForbidden();
        $this->actingAs($this->admin)->get(route('pekerja.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('pekerja.pengaduan.mulai-proses', $tiketWarga1Ts))->assertForbidden();

        // 5. Warga & Admin tidak boleh mengakses rute Pekerja; Pekerja tidak boleh akses rute Warga
        $this->actingAs($this->warga1)->get(route('pekerja.dashboard'))->assertForbidden();
        $this->actingAs($this->pekerjaTanjungSari)->get(route('warga.dashboard'))->assertForbidden();
    }
}

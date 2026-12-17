<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\TagMasalah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
    }

    public function test_admin_crud_kecamatan_dan_pencegahan_hapus_jika_sudah_dipakai(): void
    {
        $this->actingAs($this->admin);

        // Create
        $this->post(route('admin.kecamatan.store'), [
            'kode_kecamatan' => 'KEC-BARU',
            'nama_kecamatan' => 'Cempaka Putih',
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.kecamatan.index'));

        $baru = Kecamatan::where('kode_kecamatan', 'KEC-BARU')->firstOrFail();

        // Search
        $this->get(route('admin.kecamatan.index', ['q' => 'Cempaka']))
            ->assertOk()
            ->assertSee('Cempaka Putih');

        // Update + Toggle Status
        $this->put(route('admin.kecamatan.update', $baru), [
            'kode_kecamatan' => 'KEC-BARU',
            'nama_kecamatan' => 'Cempaka Raya',
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.kecamatan.index'));

        $this->patch(route('admin.kecamatan.toggle-status', $baru))
            ->assertRedirect(route('admin.kecamatan.index'));
        $this->assertSame('nonaktif', $baru->fresh()->status_aktif);

        // Delete unused succeeds
        $this->delete(route('admin.kecamatan.destroy', $baru))
            ->assertRedirect(route('admin.kecamatan.index'));
        $this->assertDatabaseMissing('kecamatan', ['id_kecamatan' => $baru->id_kecamatan]);

        // Delete used kecamatan blocked
        $bumiIndah = Kecamatan::where('nama_kecamatan', 'Bumi Indah')->firstOrFail();
        $this->delete(route('admin.kecamatan.destroy', $bumiIndah))
            ->assertRedirect(route('admin.kecamatan.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('kecamatan', ['id_kecamatan' => $bumiIndah->id_kecamatan]);
    }

    public function test_admin_crud_kelurahan_termasuk_kuota_dan_status(): void
    {
        $this->actingAs($this->admin);
        $kecamatan = Kecamatan::where('nama_kecamatan', 'Bumi Indah')->firstOrFail();

        $this->post(route('admin.kelurahan.store'), [
            'id_kecamatan' => $kecamatan->id_kecamatan,
            'kode_kelurahan' => 'KEL-BI99',
            'nama_kelurahan' => 'Harapan Baru',
            'kuota_tiket_aktif' => 25,
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.kelurahan.index'));

        $kelurahan = Kelurahan::where('kode_kelurahan', 'KEL-BI99')->firstOrFail();
        $this->assertSame(25, $kelurahan->kuota_tiket_aktif);

        $this->put(route('admin.kelurahan.update', $kelurahan), [
            'id_kecamatan' => $kecamatan->id_kecamatan,
            'kode_kelurahan' => 'KEL-BI99',
            'nama_kelurahan' => 'Harapan Baru Selatan',
            'kuota_tiket_aktif' => 30,
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.kelurahan.index'));

        $this->assertSame(30, $kelurahan->fresh()->kuota_tiket_aktif);

        $this->patch(route('admin.kelurahan.toggle-status', $kelurahan))
            ->assertRedirect(route('admin.kelurahan.index'));
        $this->assertSame('nonaktif', $kelurahan->fresh()->status_aktif);
    }

    public function test_admin_crud_kategori_dan_tag_masalah(): void
    {
        $this->actingAs($this->admin);

        // Kategori
        $this->post(route('admin.kategori.store'), [
            'nama_kategori' => 'Air Bersih',
            'deskripsi_kategori' => 'Pipa bocor dan distribusi air terganggu.',
            'estimasi_sla_hari' => 4,
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.kategori.index'));

        $kategori = Kategori::where('nama_kategori', 'Air Bersih')->firstOrFail();
        $this->patch(route('admin.kategori.toggle-status', $kategori))
            ->assertRedirect(route('admin.kategori.index'));
        $this->assertSame('nonaktif', $kategori->fresh()->status_aktif);

        // Tag Masalah
        $this->post(route('admin.tag.store'), [
            'nama_tag' => 'Darurat Pipa',
            'tingkat_urgensi' => 'tinggi',
            'status_aktif' => 'aktif',
        ])->assertRedirect(route('admin.tag.index'));

        $tag = TagMasalah::where('nama_tag', 'Darurat Pipa')->firstOrFail();
        $this->patch(route('admin.tag.toggle-status', $tag))
            ->assertRedirect(route('admin.tag.index'));
        $this->assertSame('nonaktif', $tag->fresh()->status_aktif);
    }

    public function test_admin_crud_pekerja_dan_penempatan_kelurahan(): void
    {
        $this->actingAs($this->admin);
        $karangAsih = Kelurahan::where('nama_kelurahan', 'Karang Asih')->firstOrFail();
        $tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();

        $this->post(route('admin.pekerja.store'), [
            'id_kelurahan' => $karangAsih->id_kelurahan,
            'nik' => '3271040909930099',
            'nama_lengkap' => 'Bambang Pekerja',
            'email' => 'bambang.pekerja@sipandu.test',
            'no_telepon' => '081299990000',
            'alamat_lengkap' => 'Jl. Karang Asih No. 3',
            'status_akun' => 'aktif',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.pekerja.index'));

        $pekerja = User::where('email', 'bambang.pekerja@sipandu.test')->firstOrFail();
        $this->assertSame(User::ROLE_PEKERJA, $pekerja->role);
        $this->assertSame($karangAsih->id_kelurahan, $pekerja->id_kelurahan);

        // Update penempatan kelurahan tanpa ubah password
        $this->put(route('admin.pekerja.update', $pekerja), [
            'id_kelurahan' => $tanjungSari->id_kelurahan,
            'nik' => '3271040909930099',
            'nama_lengkap' => 'Bambang Dipindah',
            'email' => 'bambang.pekerja@sipandu.test',
            'no_telepon' => '081299990000',
            'alamat_lengkap' => 'Jl. Tanjung Sari No. 7',
            'status_akun' => 'aktif',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.pekerja.index'));

        $pekerja->refresh();
        $this->assertSame($tanjungSari->id_kelurahan, $pekerja->id_kelurahan);
        $this->assertTrue(Hash::check('password123', $pekerja->password));

        // Toggle nonaktif
        $this->patch(route('admin.pekerja.toggle-status', $pekerja))
            ->assertRedirect(route('admin.pekerja.index'));
        $this->assertSame(User::STATUS_NONAKTIF, $pekerja->fresh()->status_akun);

        // Warga tidak bisa diakses lewat route pekerja
        $warga = User::where('role', User::ROLE_WARGA)->firstOrFail();
        $this->get(route('admin.pekerja.edit', $warga))->assertNotFound();
    }

    public function test_pagination_bekerja_pada_halaman_admin_kelurahan(): void
    {
        $this->actingAs($this->admin);
        $kecamatan = Kecamatan::firstOrFail();

        for ($i = 1; $i <= 8; $i++) {
            Kelurahan::create([
                'id_kecamatan' => $kecamatan->id_kecamatan,
                'kode_kelurahan' => 'KEL-PG'.$i,
                'nama_kelurahan' => 'Kelurahan Uji '.$i,
                'kuota_tiket_aktif' => 15,
                'status_aktif' => 'aktif',
            ]);
        }

        $this->get(route('admin.kelurahan.index'))
            ->assertOk()
            ->assertSee('?page=2');
    }

    public function test_semua_halaman_form_create_edit_terender_dan_master_terpakai_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->admin);

        $kecamatan = Kecamatan::firstOrFail();
        $kelurahan = Kelurahan::whereHas('pekerja')->firstOrFail();
        $kategori = Kategori::firstOrFail();
        $tag = TagMasalah::firstOrFail();
        $pekerja = User::where('role', User::ROLE_PEKERJA)->firstOrFail();
        $warga = User::where('role', User::ROLE_WARGA)->firstOrFail();

        $this->get(route('admin.kecamatan.create'))->assertOk();
        $this->get(route('admin.kecamatan.edit', $kecamatan))->assertOk();
        $this->get(route('admin.kelurahan.create'))->assertOk();
        $this->get(route('admin.kelurahan.edit', $kelurahan))->assertOk();
        $this->get(route('admin.kategori.create'))->assertOk();
        $this->get(route('admin.kategori.edit', $kategori))->assertOk();
        $this->get(route('admin.tag.create'))->assertOk();
        $this->get(route('admin.tag.edit', $tag))->assertOk();
        $this->get(route('admin.pekerja.create'))->assertOk();
        $this->get(route('admin.pekerja.edit', $pekerja))->assertOk();

        // Kelurahan yang memiliki pekerja tidak boleh dihapus
        $this->delete(route('admin.kelurahan.destroy', $kelurahan))
            ->assertRedirect(route('admin.kelurahan.index'))
            ->assertSessionHas('error');

        // Kategori, tag, dan pekerja yang sudah dipakai pada pengaduan tidak boleh dihapus
        $pengaduan = \App\Models\Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0099',
            'id_warga' => $warga->id_user,
            'id_kelurahan' => $kelurahan->id_kelurahan,
            'id_kategori' => $kategori->id_kategori,
            'id_pekerja' => $pekerja->id_user,
            'judul_pengaduan' => 'Lampu mati',
            'deskripsi_aduan' => 'Lampu jalan padam total.',
            'alamat_kejadian' => 'Jl. Raya No. 5',
            'foto_bukti_awal' => 'pengaduan/lampu.jpg',
            'status_terkini' => \App\Models\Pengaduan::STATUS_DIPROSES,
        ]);
        $pengaduan->tags()->attach($tag->id_tag);

        $this->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('error');
        $this->delete(route('admin.tag.destroy', $tag))
            ->assertRedirect(route('admin.tag.index'))
            ->assertSessionHas('error');
        $this->delete(route('admin.pekerja.destroy', $pekerja))
            ->assertRedirect(route('admin.pekerja.index'))
            ->assertSessionHas('error');
    }
}

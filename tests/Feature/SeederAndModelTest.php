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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederAndModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_wilayah_master_dan_akun_demo_sesuai_aturan(): void
    {
        $this->seed();

        $this->assertSame(3, Kecamatan::count());
        $this->assertDatabaseHas('kecamatan', ['nama_kecamatan' => 'Bumi Indah']);
        $this->assertDatabaseHas('kecamatan', ['nama_kecamatan' => 'Tirta Kencana']);
        $this->assertDatabaseHas('kecamatan', ['nama_kecamatan' => 'Mandala Sari']);

        $this->assertSame(6, Kelurahan::count());
        foreach (Kecamatan::all() as $kecamatan) {
            $this->assertSame(2, $kecamatan->kelurahan()->count());
        }

        $tanjungSari = Kelurahan::where('nama_kelurahan', 'Tanjung Sari')->firstOrFail();
        $this->assertSame('Bumi Indah', $tanjungSari->kecamatan->nama_kecamatan);

        $this->assertGreaterThanOrEqual(5, Kategori::count());
        $this->assertGreaterThanOrEqual(5, TagMasalah::count());

        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(5, User::where('role', User::ROLE_PEKERJA)->count());
        $this->assertSame(2, User::where('role', User::ROLE_WARGA)->count());

        $kelurahanTanpaPekerja = Kelurahan::whereDoesntHave('pekerjaAktif')->get();
        $this->assertCount(1, $kelurahanTanpaPekerja);
        $this->assertSame('Karang Asih', $kelurahanTanpaPekerja->first()->nama_kelurahan);

        foreach (User::all() as $user) {
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_relasi_pengaduan_tag_dan_riwayat_status_berjalan_dengan_primary_key_kustom(): void
    {
        $this->seed();

        $warga = User::where('role', User::ROLE_WARGA)->firstOrFail();
        $pekerja = User::where('role', User::ROLE_PEKERJA)->firstOrFail();
        $kelurahan = $pekerja->kelurahan;
        $kategori = Kategori::firstOrFail();
        $tags = TagMasalah::take(2)->get();

        $pengaduan = Pengaduan::create([
            'nomor_tiket' => 'ADU-2026-0001',
            'id_warga' => $warga->id_user,
            'id_kelurahan' => $kelurahan->id_kelurahan,
            'id_kategori' => $kategori->id_kategori,
            'id_pekerja' => $pekerja->id_user,
            'judul_pengaduan' => 'Jalan berlubang di depan pasar',
            'deskripsi_aduan' => 'Lubang cukup dalam membahayakan pengendara.',
            'alamat_kejadian' => 'Jl. Tanjung Sari No. 12',
            'foto_bukti_awal' => 'pengaduan/bukti-awal.jpg',
            'status_terkini' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $pengaduan->tags()->attach($tags->pluck('id_tag')->all());

        RiwayatStatus::create([
            'id_pengaduan' => $pengaduan->id_pengaduan,
            'id_aktor' => $warga->id_user,
            'status_sebelumnya' => null,
            'status_baru' => Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
            'catatan_tindakan' => 'Tiket pengaduan dibuat oleh warga.',
            'waktu_perubahan' => now(),
        ]);

        $fresh = Pengaduan::with(['warga', 'kelurahan.kecamatan', 'kategori', 'pekerja', 'tags', 'riwayatStatus.aktor'])
            ->findOrFail($pengaduan->id_pengaduan);

        $this->assertSame($warga->id_user, $fresh->warga->id_user);
        $this->assertSame($pekerja->id_user, $fresh->pekerja->id_user);
        $this->assertSame($kelurahan->id_kelurahan, $fresh->kelurahan->id_kelurahan);
        $this->assertSame($kategori->id_kategori, $fresh->kategori->id_kategori);
        $this->assertCount(2, $fresh->tags);
        $this->assertCount(1, $fresh->riwayatStatus);
        $this->assertSame($warga->id_user, $fresh->riwayatStatus->first()->aktor->id_user);
    }
}

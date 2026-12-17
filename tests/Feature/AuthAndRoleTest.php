<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_dapat_mendaftar_dengan_nik_16_digit_dan_diarahkan_ke_dashboard_warga(): void
    {
        $response = $this->post(route('register.store'), [
            'nik' => '3271019999880001',
            'nama_lengkap' => 'Dewi Anggraini',
            'email' => 'dewi.warga@sipandu.test',
            'no_telepon' => '081234567890',
            'alamat_lengkap' => 'Jl. Merdeka No. 99',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('warga.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'nik' => '3271019999880001',
            'email' => 'dewi.warga@sipandu.test',
            'role' => User::ROLE_WARGA,
            'status_akun' => User::STATUS_AKTIF,
        ]);
    }

    public function test_validasi_br01_menolak_nik_bukan_16_digit_atau_duplikat(): void
    {
        $this->seed();

        $invalidNik = $this->from(route('register'))->post(route('register.store'), [
            'nik' => '12345abc',
            'nama_lengkap' => 'Test Invalid',
            'email' => 'baru@sipandu.test',
            'no_telepon' => '081234567890',
            'alamat_lengkap' => 'Jl. Melati No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $invalidNik->assertSessionHasErrors(['nik']);
        $this->assertGuest();

        $duplicate = $this->from(route('register'))->post(route('register.store'), [
            'nik' => '3271011505950001',
            'nama_lengkap' => 'Duplikat',
            'email' => 'warga1@sipandu.test',
            'no_telepon' => '081234567890',
            'alamat_lengkap' => 'Jl. Melati No. 2',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $duplicate->assertSessionHasErrors(['nik', 'email']);
        $this->assertGuest();
    }

    public function test_login_masing_masing_peran_mengarahkan_ke_dashboard_tanpa_remember_cookie(): void
    {
        $this->seed();

        $cases = [
            [
                'email' => 'admin@sipandu.test',
                'loginRoute' => 'login.admin',
                'postRoute' => 'login.admin.store',
                'dashboardRoute' => 'admin.dashboard',
            ],
            [
                'email' => 'pekerja.tanjungsari@sipandu.test',
                'loginRoute' => 'login.pekerja',
                'postRoute' => 'login.pekerja.store',
                'dashboardRoute' => 'pekerja.dashboard',
            ],
            [
                'email' => 'warga1@sipandu.test',
                'loginRoute' => 'login.warga',
                'postRoute' => 'login.warga.store',
                'dashboardRoute' => 'warga.dashboard',
            ],
        ];

        foreach ($cases as $case) {
            $response = $this->from(route($case['loginRoute']))->post(route($case['postRoute']), [
                'email' => $case['email'],
                'password' => 'password',
            ]);

            $response->assertRedirect(route($case['dashboardRoute']));
            $this->assertAuthenticated();
            $this->assertEmpty(array_filter(
                $response->headers->getCookies(),
                fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web')
            ));

            $this->post(route('logout'))->assertRedirect(route($case['loginRoute']));
            $this->assertGuest();
        }
    }

    public function test_login_ditolak_jika_salah_halaman_peran(): void
    {
        $this->seed();

        // Warga mencoba masuk lewat halaman Admin Kota
        $this->from(route('login.admin'))->post(route('login.admin.store'), [
            'email' => 'warga1@sipandu.test',
            'password' => 'password',
        ])->assertRedirect(route('login.admin'))
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // Admin mencoba masuk lewat halaman Pekerja Wilayah
        $this->from(route('login.pekerja'))->post(route('login.pekerja.store'), [
            'email' => 'admin@sipandu.test',
            'password' => 'password',
        ])->assertRedirect(route('login.pekerja'))
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // Pekerja mencoba masuk lewat halaman Warga
        $this->from(route('login.warga'))->post(route('login.warga.store'), [
            'email' => 'pekerja.tanjungsari@sipandu.test',
            'password' => 'password',
        ])->assertRedirect(route('login.warga'))
            ->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_ditolak_jika_akun_berstatus_nonaktif(): void
    {
        $user = User::factory()->nonaktif()->create([
            'email' => 'nonaktif@sipandu.test',
        ]);

        $response = $this->from(route('login.warga'))->post(route('login.warga.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login.warga'));
        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_middleware_role_memblokir_akses_lintas_peran_dan_akun_yang_dinonaktifkan(): void
    {
        $this->seed();

        // Tamu diarahkan ke halaman login sesuai prefix URL
        $this->get(route('admin.dashboard'))->assertRedirect(route('login.admin'));
        $this->get(route('pekerja.dashboard'))->assertRedirect(route('login.pekerja'));
        $this->get(route('warga.dashboard'))->assertRedirect(route('login'));

        $warga = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $pekerja = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $admin = User::where('email', 'admin@sipandu.test')->firstOrFail();

        $this->actingAs($warga)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($warga)->get(route('pekerja.dashboard'))->assertForbidden();
        $this->actingAs($pekerja)->get(route('admin.kecamatan.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('warga.dashboard'))->assertForbidden();

        // Jika akun sedang login lalu dinonaktifkan, request berikutnya ditolak dan dikeluarkan ke login perannya
        $pekerja->update(['status_akun' => User::STATUS_NONAKTIF]);
        $kicked = $this->actingAs($pekerja)->get(route('pekerja.dashboard'));
        $kicked->assertRedirect(route('login.pekerja'));
        $this->assertGuest();
    }

    public function test_halaman_auth_dropdown_navbar_dan_navbar_tiap_role_terender_sesuai_peran(): void
    {
        $this->seed();

        $this->get(route('login.warga'))
            ->assertOk()
            ->assertSee('Masuk sebagai Warga')
            ->assertSee('Masuk sebagai Admin Kota')
            ->assertSee('Masuk sebagai Pekerja Wilayah')
            ->assertSee(route('login.admin'))
            ->assertSee(route('login.pekerja'));

        $this->get(route('login.admin'))
            ->assertOk()
            ->assertSee('Masuk sebagai Admin Kota');

        $this->get(route('login.pekerja'))
            ->assertOk()
            ->assertSee('Masuk sebagai Pekerja Wilayah');

        $this->get(route('register'))->assertOk()->assertSee('NIK (16 Digit)');

        $warga = User::where('email', 'warga1@sipandu.test')->firstOrFail();
        $this->actingAs($warga)
            ->get(route('warga.dashboard'))
            ->assertOk()
            ->assertSee('Portal Warga')
            ->assertDontSee('Kelola Kecamatan');

        $admin = User::where('email', 'admin@sipandu.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin Kota')
            ->assertSee('Pekerja Wilayah');

        $pekerja = User::where('email', 'pekerja.tanjungsari@sipandu.test')->firstOrFail();
        $this->actingAs($pekerja)
            ->get(route('pekerja.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pekerja Wilayah')
            ->assertSee('Tanjung Sari');
    }
}

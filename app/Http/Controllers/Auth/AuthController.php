<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterWargaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginWarga(): View
    {
        return view('auth.login-warga');
    }

    public function showLoginAdmin(): View
    {
        return view('auth.login-admin');
    }

    public function showLoginPekerja(): View
    {
        return view('auth.login-pekerja');
    }

    public function loginWarga(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLoginForRole($request, User::ROLE_WARGA);
    }

    public function loginAdmin(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLoginForRole($request, User::ROLE_ADMIN);
    }

    public function loginPekerja(LoginRequest $request): RedirectResponse
    {
        return $this->attemptLoginForRole($request, User::ROLE_PEKERJA);
    }

    private function attemptLoginForRole(LoginRequest $request, string $expectedRole): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, false)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau kata sandi tidak sesuai.',
                ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->isAktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda saat ini berstatus nonaktif. Silakan hubungi Admin Kota.',
                ]);
        }

        if ($user->role !== $expectedRole) {
            $labelHalaman = User::labelForRole($expectedRole);
            $labelAkun = $user->roleLabel();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Akun Anda terdaftar sebagai {$labelAkun}, bukan {$labelHalaman}. Silakan masuk melalui halaman login {$labelAkun}.",
                ]);
        }

        $request->session()->regenerate();

        return redirect()
            ->route($user->dashboardRouteName())
            ->with('success', 'Selamat datang kembali, '.$user->nama_lengkap.'.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterWargaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'id_kelurahan' => null,
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'no_telepon' => $validated['no_telepon'],
            'alamat_lengkap' => $validated['alamat_lengkap'],
            'role' => User::ROLE_WARGA,
            'status_akun' => User::STATUS_AKTIF,
        ]);

        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()
            ->route('warga.dashboard')
            ->with('success', 'Pendaftaran akun warga berhasil. Selamat datang di SIPANDU-KM!');
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $redirectRoute = $user ? $user->loginRouteName() : 'login';

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route($redirectRoute)
            ->with('success', 'Anda telah keluar dari SIPANDU-KM.');
    }
}

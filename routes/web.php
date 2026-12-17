<?php

use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\KecamatanController;
use App\Http\Controllers\Admin\KelurahanController;
use App\Http\Controllers\Admin\PekerjaController;
use App\Http\Controllers\Admin\PengaduanController as AdminPengaduanController;
use App\Http\Controllers\Admin\TagMasalahController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Pekerja\PengaduanController as PekerjaPengaduanController;
use App\Http\Controllers\Warga\PengaduanController as WargaPengaduanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginWarga'])->name('login');
    Route::post('/login', [AuthController::class, 'loginWarga'])->name('login.store');

    Route::get('/login/warga', [AuthController::class, 'showLoginWarga'])->name('login.warga');
    Route::post('/login/warga', [AuthController::class, 'loginWarga'])->name('login.warga.store');

    Route::get('/login/admin', [AuthController::class, 'showLoginAdmin'])->name('login.admin');
    Route::post('/login/admin', [AuthController::class, 'loginAdmin'])->name('login.admin.store');

    Route::get('/login/pekerja', [AuthController::class, 'showLoginPekerja'])->name('login.pekerja');
    Route::post('/login/pekerja', [AuthController::class, 'loginPekerja'])->name('login.pekerja.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:warga,admin_kota,pekerja_wilayah')
        ->name('dashboard');
});

Route::middleware(['auth', 'role:warga'])
    ->prefix('warga')
    ->name('warga.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'warga'])->name('dashboard');
        Route::get('/kecamatan/{kecamatan}/kelurahan', [WargaPengaduanController::class, 'kelurahanByKecamatan'])
            ->name('kecamatan.kelurahan');
        Route::get('/pengaduan-cek-duplikat', [WargaPengaduanController::class, 'cekDuplikat'])
            ->name('pengaduan.cek-duplikat');
        Route::resource('pengaduan', WargaPengaduanController::class)
            ->only(['index', 'create', 'store', 'show']);
        Route::post('/pengaduan/{pengaduan}/konfirmasi-selesai', [WargaPengaduanController::class, 'konfirmasiSelesai'])
            ->name('pengaduan.konfirmasi-selesai');
        Route::post('/pengaduan/{pengaduan}/reopen', [WargaPengaduanController::class, 'reopen'])
            ->name('pengaduan.reopen');
    });

Route::middleware(['auth', 'role:pekerja_wilayah'])
    ->prefix('pekerja')
    ->name('pekerja.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'pekerja'])->name('dashboard');
        Route::get('/pengaduan/{pengaduan}', [PekerjaPengaduanController::class, 'show'])
            ->name('pengaduan.show');
        Route::post('/pengaduan/{pengaduan}/mulai-proses', [PekerjaPengaduanController::class, 'mulaiProses'])
            ->name('pengaduan.mulai-proses');
        Route::post('/pengaduan/{pengaduan}/retur', [PekerjaPengaduanController::class, 'retur'])
            ->name('pengaduan.retur');
        Route::post('/pengaduan/{pengaduan}/selesaikan', [PekerjaPengaduanController::class, 'selesaikan'])
            ->name('pengaduan.selesaikan');
    });

Route::middleware(['auth', 'role:admin_kota'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('/pengaduan', [AdminPengaduanController::class, 'index'])
            ->name('pengaduan.index');
        Route::get('/pengaduan/{pengaduan}', [AdminPengaduanController::class, 'show'])
            ->name('pengaduan.show');
        Route::patch('/pengaduan/{pengaduan}/koreksi-kelurahan', [AdminPengaduanController::class, 'koreksiKelurahan'])
            ->name('pengaduan.koreksi-kelurahan');
        Route::post('/pengaduan/{pengaduan}/disposisi', [AdminPengaduanController::class, 'disposisi'])
            ->name('pengaduan.disposisi');
        Route::post('/pengaduan/{pengaduan}/tolak', [AdminPengaduanController::class, 'tolak'])
            ->name('pengaduan.tolak');

        Route::patch('/kecamatan/{kecamatan}/toggle-status', [KecamatanController::class, 'toggleStatus'])
            ->name('kecamatan.toggle-status');
        Route::resource('kecamatan', KecamatanController::class)->except(['show']);

        Route::patch('/kelurahan/{kelurahan}/toggle-status', [KelurahanController::class, 'toggleStatus'])
            ->name('kelurahan.toggle-status');
        Route::resource('kelurahan', KelurahanController::class)->except(['show']);

        Route::patch('/kategori/{kategori}/toggle-status', [KategoriController::class, 'toggleStatus'])
            ->name('kategori.toggle-status');
        Route::resource('kategori', KategoriController::class)->except(['show']);

        Route::patch('/tag/{tag}/toggle-status', [TagMasalahController::class, 'toggleStatus'])
            ->name('tag.toggle-status');
        Route::resource('tag', TagMasalahController::class)
            ->parameters(['tag' => 'tag'])
            ->except(['show']);

        Route::patch('/pekerja/{pekerja}/toggle-status', [PekerjaController::class, 'toggleStatus'])
            ->name('pekerja.toggle-status');
        Route::resource('pekerja', PekerjaController::class)->except(['show']);
    });

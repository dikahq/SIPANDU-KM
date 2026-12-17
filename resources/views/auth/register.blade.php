@extends('layouts.app')

@section('title', 'Daftar Akun Warga')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold mb-1">Pendaftaran Akun Warga</h1>
                    <p class="text-muted small mb-0">Gunakan NIK 16 digit dan email aktif untuk membuat akun SIPANDU-KM</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger small">
                        <div class="fw-semibold mb-1">Terjadi kesalahan validasi:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('register.store') }}" method="POST" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="nik" class="form-label fw-semibold">NIK (16 Digit)</label>
                        <input
                            type="text"
                            class="form-control @error('nik') is-invalid @enderror"
                            id="nik"
                            name="nik"
                            value="{{ old('nik') }}"
                            maxlength="16"
                            inputmode="numeric"
                            placeholder="Contoh: 3271011505950001"
                            required
                        >
                        <div class="form-text">Harus berupa 16 digit angka dan belum terdaftar.</div>
                        @error('nik')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap</label>
                        <input
                            type="text"
                            class="form-control @error('nama_lengkap') is-invalid @enderror"
                            id="nama_lengkap"
                            name="nama_lengkap"
                            value="{{ old('nama_lengkap') }}"
                            maxlength="100"
                            placeholder="Masukkan nama lengkap sesuai KTP"
                            required
                        >
                        @error('nama_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email</label>
                            <input
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                maxlength="100"
                                placeholder="warga@contoh.id"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="no_telepon" class="form-label fw-semibold">Nomor Telepon</label>
                            <input
                                type="text"
                                class="form-control @error('no_telepon') is-invalid @enderror"
                                id="no_telepon"
                                name="no_telepon"
                                value="{{ old('no_telepon') }}"
                                maxlength="15"
                                placeholder="0812xxxxxxxx"
                                required
                            >
                            @error('no_telepon')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="alamat_lengkap" class="form-label fw-semibold">Alamat Lengkap</label>
                        <textarea
                            class="form-control @error('alamat_lengkap') is-invalid @enderror"
                            id="alamat_lengkap"
                            name="alamat_lengkap"
                            rows="2"
                            maxlength="150"
                            placeholder="Jl. Contoh No. 10, RT/RW, Kelurahan, Kecamatan"
                            required
                        >{{ old('alamat_lengkap') }}</textarea>
                        @error('alamat_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                            <input
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                required
                            >
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
                            <input
                                type="password"
                                class="form-control"
                                id="password_confirmation"
                                name="password_confirmation"
                                placeholder="Ulangi kata sandi"
                                required
                            >
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-person-check me-1"></i>Daftar Akun Warga
                        </button>
                    </div>
                </form>

                <div class="text-center small text-muted">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">Masuk di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

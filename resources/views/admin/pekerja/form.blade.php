@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Akun Pekerja' : 'Tambah Akun Pekerja')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 fw-bold mb-0">{{ $isEdit ? 'Ubah Akun Pekerja Wilayah' : 'Tambah Akun Pekerja Wilayah' }}</h1>
            <a href="{{ route('admin.pekerja.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $isEdit ? route('admin.pekerja.update', $pekerja) : route('admin.pekerja.store') }}" method="POST" novalidate>
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="id_kelurahan" class="form-label fw-semibold">Penempatan Kelurahan</label>
                        <select class="form-select @error('id_kelurahan') is-invalid @enderror" id="id_kelurahan" name="id_kelurahan" required>
                            <option value="">-- Pilih Kelurahan Tugas --</option>
                            @foreach ($kelurahans as $kel)
                                <option value="{{ $kel->id_kelurahan }}" @selected((string) old('id_kelurahan', $pekerja->id_kelurahan) === (string) $kel->id_kelurahan)>
                                    {{ $kel->nama_kelurahan }} - Kec. {{ $kel->kecamatan?->nama_kecamatan ?? '-' }}@if (! $kel->isAktif()) [Nonaktif] @endif
                                </option>
                            @endforeach
                        </select>
                        @error('id_kelurahan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="nik" class="form-label fw-semibold">NIK (16 Digit)</label>
                            <input
                                type="text"
                                class="form-control @error('nik') is-invalid @enderror"
                                id="nik"
                                name="nik"
                                value="{{ old('nik', $pekerja->nik) }}"
                                maxlength="16"
                                inputmode="numeric"
                                placeholder="16 digit angka"
                                required
                            >
                            @error('nik')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap</label>
                            <input
                                type="text"
                                class="form-control @error('nama_lengkap') is-invalid @enderror"
                                id="nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('nama_lengkap', $pekerja->nama_lengkap) }}"
                                maxlength="100"
                                required
                            >
                            @error('nama_lengkap')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email</label>
                            <input
                                type="email"
                                class="form-control @error('email') is-invalid @enderror"
                                id="email"
                                name="email"
                                value="{{ old('email', $pekerja->email) }}"
                                maxlength="100"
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
                                value="{{ old('no_telepon', $pekerja->no_telepon) }}"
                                maxlength="15"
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
                            required
                        >{{ old('alamat_lengkap', $pekerja->alamat_lengkap) }}</textarea>
                        @error('alamat_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="status_akun" class="form-label fw-semibold">Status Akun</label>
                        <select class="form-select @error('status_akun') is-invalid @enderror" id="status_akun" name="status_akun" required>
                            <option value="aktif" @selected(old('status_akun', $pekerja->status_akun) === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(old('status_akun', $pekerja->status_akun) === 'nonaktif')>Nonaktif</option>
                        </select>
                        @error('status_akun')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">
                                Kata Sandi
                                @if ($isEdit)
                                    <span class="text-muted fw-normal small">(kosongkan jika tidak diubah)</span>
                                @endif
                            </label>
                            <input
                                type="password"
                                class="form-control @error('password') is-invalid @enderror"
                                id="password"
                                name="password"
                                placeholder="Minimal 8 karakter"
                                {{ $isEdit ? '' : 'required' }}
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
                                {{ $isEdit ? '' : 'required' }}
                            >
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pekerja' }}
                        </button>
                        <a href="{{ route('admin.pekerja.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Kecamatan' : 'Tambah Kecamatan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 fw-bold mb-0">{{ $isEdit ? 'Ubah Kecamatan' : 'Tambah Kecamatan' }}</h1>
            <a href="{{ route('admin.kecamatan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $isEdit ? route('admin.kecamatan.update', $kecamatan) : route('admin.kecamatan.store') }}" method="POST" novalidate>
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="kode_kecamatan" class="form-label fw-semibold">Kode Kecamatan</label>
                        <input
                            type="text"
                            class="form-control @error('kode_kecamatan') is-invalid @enderror"
                            id="kode_kecamatan"
                            name="kode_kecamatan"
                            value="{{ old('kode_kecamatan', $kecamatan->kode_kecamatan) }}"
                            maxlength="10"
                            placeholder="Contoh: KEC-BI"
                            required
                        >
                        @error('kode_kecamatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nama_kecamatan" class="form-label fw-semibold">Nama Kecamatan</label>
                        <input
                            type="text"
                            class="form-control @error('nama_kecamatan') is-invalid @enderror"
                            id="nama_kecamatan"
                            name="nama_kecamatan"
                            value="{{ old('nama_kecamatan', $kecamatan->nama_kecamatan) }}"
                            maxlength="50"
                            placeholder="Masukkan nama kecamatan"
                            required
                        >
                        @error('nama_kecamatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="status_aktif" class="form-label fw-semibold">Status</label>
                        <select class="form-select @error('status_aktif') is-invalid @enderror" id="status_aktif" name="status_aktif" required>
                            <option value="aktif" @selected(old('status_aktif', $kecamatan->status_aktif) === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected(old('status_aktif', $kecamatan->status_aktif) === 'nonaktif')>Nonaktif</option>
                        </select>
                        @error('status_aktif')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kecamatan' }}
                        </button>
                        <a href="{{ route('admin.kecamatan.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

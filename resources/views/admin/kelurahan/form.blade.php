@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Kelurahan' : 'Tambah Kelurahan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 fw-bold mb-0">{{ $isEdit ? 'Ubah Kelurahan' : 'Tambah Kelurahan' }}</h1>
            <a href="{{ route('admin.kelurahan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $isEdit ? route('admin.kelurahan.update', $kelurahan) : route('admin.kelurahan.store') }}" method="POST" novalidate>
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="id_kecamatan" class="form-label fw-semibold">Kecamatan</label>
                        <select class="form-select @error('id_kecamatan') is-invalid @enderror" id="id_kecamatan" name="id_kecamatan" required>
                            <option value="">-- Pilih Kecamatan --</option>
                            @foreach ($kecamatans as $kec)
                                <option value="{{ $kec->id_kecamatan }}" @selected((string) old('id_kecamatan', $kelurahan->id_kecamatan) === (string) $kec->id_kecamatan)>
                                    {{ $kec->nama_kecamatan }} ({{ $kec->kode_kecamatan }})@if (! $kec->isAktif()) [Nonaktif] @endif
                                </option>
                            @endforeach
                        </select>
                        @error('id_kecamatan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="kode_kelurahan" class="form-label fw-semibold">Kode Kelurahan</label>
                        <input
                            type="text"
                            class="form-control @error('kode_kelurahan') is-invalid @enderror"
                            id="kode_kelurahan"
                            name="kode_kelurahan"
                            value="{{ old('kode_kelurahan', $kelurahan->kode_kelurahan) }}"
                            maxlength="10"
                            placeholder="Contoh: KEL-BI01"
                            required
                        >
                        @error('kode_kelurahan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="nama_kelurahan" class="form-label fw-semibold">Nama Kelurahan</label>
                        <input
                            type="text"
                            class="form-control @error('nama_kelurahan') is-invalid @enderror"
                            id="nama_kelurahan"
                            name="nama_kelurahan"
                            value="{{ old('nama_kelurahan', $kelurahan->nama_kelurahan) }}"
                            maxlength="50"
                            placeholder="Masukkan nama kelurahan"
                            required
                        >
                        @error('nama_kelurahan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="kuota_tiket_aktif" class="form-label fw-semibold">Kuota Tiket Aktif</label>
                            <input
                                type="number"
                                class="form-control @error('kuota_tiket_aktif') is-invalid @enderror"
                                id="kuota_tiket_aktif"
                                name="kuota_tiket_aktif"
                                value="{{ old('kuota_tiket_aktif', $kelurahan->kuota_tiket_aktif) }}"
                                min="1"
                                max="1000"
                                required
                            >
                            <div class="form-text">Batas maksimal tiket didisposisikan + diproses (BR-07).</div>
                            @error('kuota_tiket_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="status_aktif" class="form-label fw-semibold">Status</label>
                            <select class="form-select @error('status_aktif') is-invalid @enderror" id="status_aktif" name="status_aktif" required>
                                <option value="aktif" @selected(old('status_aktif', $kelurahan->status_aktif) === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected(old('status_aktif', $kelurahan->status_aktif) === 'nonaktif')>Nonaktif</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kelurahan' }}
                        </button>
                        <a href="{{ route('admin.kelurahan.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

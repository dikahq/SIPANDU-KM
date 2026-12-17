@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Kategori' : 'Tambah Kategori')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 fw-bold mb-0">{{ $isEdit ? 'Ubah Kategori' : 'Tambah Kategori' }}</h1>
            <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $isEdit ? route('admin.kategori.update', $kategori) : route('admin.kategori.store') }}" method="POST" novalidate>
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="nama_kategori" class="form-label fw-semibold">Nama Kategori</label>
                        <input
                            type="text"
                            class="form-control @error('nama_kategori') is-invalid @enderror"
                            id="nama_kategori"
                            name="nama_kategori"
                            value="{{ old('nama_kategori', $kategori->nama_kategori) }}"
                            maxlength="50"
                            placeholder="Contoh: Jalan & Trotoar"
                            required
                        >
                        @error('nama_kategori')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi_kategori" class="form-label fw-semibold">Deskripsi Kategori</label>
                        <textarea
                            class="form-control @error('deskripsi_kategori') is-invalid @enderror"
                            id="deskripsi_kategori"
                            name="deskripsi_kategori"
                            rows="3"
                            maxlength="150"
                            placeholder="Ringkasan jenis masalah pada kategori ini"
                            required
                        >{{ old('deskripsi_kategori', $kategori->deskripsi_kategori) }}</textarea>
                        @error('deskripsi_kategori')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="estimasi_sla_hari" class="form-label fw-semibold">Estimasi SLA (Hari)</label>
                            <input
                                type="number"
                                class="form-control @error('estimasi_sla_hari') is-invalid @enderror"
                                id="estimasi_sla_hari"
                                name="estimasi_sla_hari"
                                value="{{ old('estimasi_sla_hari', $kategori->estimasi_sla_hari) }}"
                                min="1"
                                max="365"
                                required
                            >
                            @error('estimasi_sla_hari')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="status_aktif" class="form-label fw-semibold">Status</label>
                            <select class="form-select @error('status_aktif') is-invalid @enderror" id="status_aktif" name="status_aktif" required>
                                <option value="aktif" @selected(old('status_aktif', $kategori->status_aktif) === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected(old('status_aktif', $kategori->status_aktif) === 'nonaktif')>Nonaktif</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                        </button>
                        <a href="{{ route('admin.kategori.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

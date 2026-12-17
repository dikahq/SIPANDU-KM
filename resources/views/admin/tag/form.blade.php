@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Tag Masalah' : 'Tambah Tag Masalah')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h4 fw-bold mb-0">{{ $isEdit ? 'Ubah Tag Masalah' : 'Tambah Tag Masalah' }}</h1>
            <a href="{{ route('admin.tag.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $isEdit ? route('admin.tag.update', $tag) : route('admin.tag.store') }}" method="POST" novalidate>
                    @csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="nama_tag" class="form-label fw-semibold">Nama Tag</label>
                        <input
                            type="text"
                            class="form-control @error('nama_tag') is-invalid @enderror"
                            id="nama_tag"
                            name="nama_tag"
                            value="{{ old('nama_tag', $tag->nama_tag) }}"
                            maxlength="40"
                            placeholder="Contoh: Membahayakan Pengendara"
                            required
                        >
                        @error('nama_tag')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="tingkat_urgensi" class="form-label fw-semibold">Tingkat Urgensi</label>
                            <select class="form-select @error('tingkat_urgensi') is-invalid @enderror" id="tingkat_urgensi" name="tingkat_urgensi" required>
                                <option value="rendah" @selected(old('tingkat_urgensi', $tag->tingkat_urgensi) === 'rendah')>Rendah</option>
                                <option value="sedang" @selected(old('tingkat_urgensi', $tag->tingkat_urgensi) === 'sedang')>Sedang</option>
                                <option value="tinggi" @selected(old('tingkat_urgensi', $tag->tingkat_urgensi) === 'tinggi')>Tinggi</option>
                            </select>
                            @error('tingkat_urgensi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="status_aktif" class="form-label fw-semibold">Status</label>
                            <select class="form-select @error('status_aktif') is-invalid @enderror" id="status_aktif" name="status_aktif" required>
                                <option value="aktif" @selected(old('status_aktif', $tag->status_aktif) === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected(old('status_aktif', $tag->status_aktif) === 'nonaktif')>Nonaktif</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tag' }}
                        </button>
                        <a href="{{ route('admin.tag.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

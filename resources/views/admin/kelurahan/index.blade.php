@extends('layouts.app')

@section('title', 'Kelola Kelurahan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Master Data Kelurahan & Kuota</h1>
        <p class="text-muted small mb-0">Kelola daftar kelurahan, kuota tiket aktif, serta status keaktifannya.</p>
    </div>
    <a href="{{ route('admin.kelurahan.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kelurahan
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.kelurahan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="{{ $search }}" placeholder="Cari kode, kelurahan, atau kecamatan...">
            </div>
            <div class="col-md-3">
                <label for="id_kecamatan" class="form-label small fw-semibold">Kecamatan</label>
                <select class="form-select" id="id_kecamatan" name="id_kecamatan">
                    <option value="">Semua Kecamatan</option>
                    @foreach ($kecamatans as $kec)
                        <option value="{{ $kec->id_kecamatan }}" @selected((string) $kecamatanId === (string) $kec->id_kecamatan)>
                            {{ $kec->nama_kecamatan }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status_aktif" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status_aktif" name="status_aktif">
                    <option value="">Semua</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="{{ route('admin.kelurahan.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Kelurahan</th>
                    <th>Kecamatan</th>
                    <th class="text-center">Kuota Tiket Aktif</th>
                    <th class="text-center">Pekerja Aktif</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kelurahans as $item)
                    <tr>
                        <td>{{ $kelurahans->firstItem() + $loop->index }}</td>
                        <td><span class="badge text-bg-light border">{{ $item->kode_kelurahan }}</span></td>
                        <td class="fw-semibold">{{ $item->nama_kelurahan }}</td>
                        <td>
                            {{ $item->kecamatan?->nama_kecamatan ?? '-' }}
                            @if ($item->kecamatan && ! $item->kecamatan->isAktif())
                                <span class="badge text-bg-secondary ms-1">Kec. Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge text-bg-primary">{{ $item->kuota_tiket_aktif }}</span>
                        </td>
                        <td class="text-center">
                            @if ($item->pekerja_aktif_count > 0)
                                <span class="badge text-bg-info">{{ $item->pekerja_aktif_count }} pekerja</span>
                            @else
                                <span class="badge text-bg-warning">Belum ada pekerja</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($item->isAktif())
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.kelurahan.edit', $item) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Ubah
                                </a>
                                <form action="{{ route('admin.kelurahan.toggle-status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $item->isAktif() ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $item->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($item->pekerja_aktif_count === 0 && $item->pengaduan_count === 0)
                                    <form action="{{ route('admin.kelurahan.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kelurahan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Data kelurahan tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($kelurahans->hasPages())
        <div class="card-footer bg-white">
            {{ $kelurahans->links() }}
        </div>
    @endif
</div>
@endsection

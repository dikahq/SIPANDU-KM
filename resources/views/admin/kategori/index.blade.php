@extends('layouts.app')

@section('title', 'Kelola Kategori')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Master Data Kategori Aduan</h1>
        <p class="text-muted small mb-0">Kelola kategori pengaduan, estimasi SLA (hari), dan status keaktifannya.</p>
    </div>
    <a href="{{ route('admin.kategori.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kategori
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.kategori.index') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="{{ $search }}" placeholder="Cari nama atau deskripsi kategori...">
            </div>
            <div class="col-md-3">
                <label for="status_aktif" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status_aktif" name="status_aktif">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Estimasi SLA</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategoris as $item)
                    <tr>
                        <td>{{ $kategoris->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $item->nama_kategori }}</td>
                        <td class="small text-muted">{{ $item->deskripsi_kategori }}</td>
                        <td class="text-center">{{ $item->estimasi_sla_hari }} hari</td>
                        <td class="text-center">
                            @if ($item->isAktif())
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.kategori.edit', $item) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Ubah
                                </a>
                                <form action="{{ route('admin.kategori.toggle-status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $item->isAktif() ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $item->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($item->pengaduan_count === 0)
                                    <form action="{{ route('admin.kategori.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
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
                        <td colspan="6" class="text-center text-muted py-4">Data kategori tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($kategoris->hasPages())
        <div class="card-footer bg-white">
            {{ $kategoris->links() }}
        </div>
    @endif
</div>
@endsection

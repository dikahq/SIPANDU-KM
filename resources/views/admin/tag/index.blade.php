@extends('layouts.app')

@section('title', 'Kelola Tag Masalah')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Master Data Tag Masalah</h1>
        <p class="text-muted small mb-0">Kelola label tag masalah, tingkat urgensi, dan status keaktifannya.</p>
    </div>
    <a href="{{ route('admin.tag.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Tag Masalah
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.tag.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="{{ $search }}" placeholder="Cari nama tag...">
            </div>
            <div class="col-md-3">
                <label for="tingkat_urgensi" class="form-label small fw-semibold">Tingkat Urgensi</label>
                <select class="form-select" id="tingkat_urgensi" name="tingkat_urgensi">
                    <option value="">Semua Urgensi</option>
                    <option value="rendah" @selected($urgensi === 'rendah')>Rendah</option>
                    <option value="sedang" @selected($urgensi === 'sedang')>Sedang</option>
                    <option value="tinggi" @selected($urgensi === 'tinggi')>Tinggi</option>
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
                <a href="{{ route('admin.tag.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Nama Tag</th>
                    <th class="text-center">Tingkat Urgensi</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tags as $item)
                    <tr>
                        <td>{{ $tags->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $item->nama_tag }}</td>
                        <td class="text-center">
                            @php
                                $urgensiClass = match ($item->tingkat_urgensi) {
                                    'tinggi' => 'text-bg-danger',
                                    'sedang' => 'text-bg-warning',
                                    default => 'text-bg-info',
                                };
                            @endphp
                            <span class="badge {{ $urgensiClass }}">{{ ucfirst($item->tingkat_urgensi) }}</span>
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
                                <a href="{{ route('admin.tag.edit', $item) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Ubah
                                </a>
                                <form action="{{ route('admin.tag.toggle-status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $item->isAktif() ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $item->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($item->pengaduan_count === 0)
                                    <form action="{{ route('admin.tag.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus tag masalah ini?');">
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
                        <td colspan="5" class="text-center text-muted py-4">Data tag masalah tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tags->hasPages())
        <div class="card-footer bg-white">
            {{ $tags->links() }}
        </div>
    @endif
</div>
@endsection

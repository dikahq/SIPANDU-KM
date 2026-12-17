@extends('layouts.app')

@section('title', 'Kelola Akun Pekerja Wilayah')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Akun Pekerja Wilayah</h1>
        <p class="text-muted small mb-0">Kelola akun pekerja lapangan, penempatan kelurahan, dan status aktif/nonaktif.</p>
    </div>
    <a href="{{ route('admin.pekerja.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pekerja Wilayah
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.pekerja.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input type="text" class="form-control" id="q" name="q" value="{{ $search }}" placeholder="Cari nama, email, NIK, atau telepon...">
            </div>
            <div class="col-md-3">
                <label for="id_kelurahan" class="form-label small fw-semibold">Kelurahan</label>
                <select class="form-select" id="id_kelurahan" name="id_kelurahan">
                    <option value="">Semua Kelurahan</option>
                    @foreach ($kelurahans as $kel)
                        <option value="{{ $kel->id_kelurahan }}" @selected((string) $kelurahanId === (string) $kel->id_kelurahan)>
                            {{ $kel->nama_kelurahan }} ({{ $kel->kecamatan?->nama_kecamatan }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status_akun" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status_akun" name="status_akun">
                    <option value="">Semua</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="{{ route('admin.pekerja.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Nama & NIK</th>
                    <th>Kontak</th>
                    <th>Penempatan Kelurahan</th>
                    <th class="text-center">Status Akun</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pekerjas as $item)
                    <tr>
                        <td>{{ $pekerjas->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->nama_lengkap }}</div>
                            <div class="small text-muted">NIK: {{ $item->nik }}</div>
                        </td>
                        <td>
                            <div class="small">{{ $item->email }}</div>
                            <div class="small text-muted">{{ $item->no_telepon }}</div>
                        </td>
                        <td>
                            @if ($item->kelurahan)
                                <div class="fw-medium">{{ $item->kelurahan->nama_kelurahan }}</div>
                                <div class="small text-muted">Kec. {{ $item->kelurahan->kecamatan?->nama_kecamatan ?? '-' }}</div>
                            @else
                                <span class="badge text-bg-warning">Belum ditempatkan</span>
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
                                <a href="{{ route('admin.pekerja.edit', $item) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Ubah
                                </a>
                                <form action="{{ route('admin.pekerja.toggle-status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm {{ $item->isAktif() ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $item->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($item->pengaduan_ditangani_count === 0)
                                    <form action="{{ route('admin.pekerja.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus akun pekerja ini?');">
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
                        <td colspan="6" class="text-center text-muted py-4">Data pekerja wilayah tidak ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($pekerjas->hasPages())
        <div class="card-footer bg-white">
            {{ $pekerjas->links() }}
        </div>
    @endif
</div>
@endsection

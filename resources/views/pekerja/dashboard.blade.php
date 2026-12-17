@extends('layouts.app')

@section('title', 'Dashboard Pekerja Wilayah')

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge text-bg-info mb-2">Pekerja Wilayah</span>
                <h1 class="h4 fw-bold mb-1">Halo, {{ $user->nama_lengkap }}</h1>
                <p class="text-muted mb-0">
                    Wilayah Tugas:
                    @if ($user->kelurahan)
                        <strong>Kelurahan {{ $user->kelurahan->nama_kelurahan }}</strong>,
                        Kecamatan {{ $user->kelurahan->kecamatan?->nama_kecamatan ?? '-' }}
                        &bull; Kuota Aktif: <strong>{{ $user->kelurahan->kuota_tiket_aktif }}</strong> tiket
                    @else
                        <span class="text-danger">Belum ditempatkan di kelurahan</span>
                    @endif
                </p>
            </div>
            <div>
                <span class="badge text-bg-success fs-6">Status Akun: {{ ucfirst($user->status_akun) }}</span>
            </div>
        </div>
    </div>
</div>

@if (! $user->kelurahan)
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Akun Anda belum memiliki penempatan kelurahan. Silakan hubungi Admin Kota.
    </div>
@else
    {{-- Statistik Status Wilayah --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <a href="{{ route('pekerja.dashboard', ['status' => 'didisposisikan']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <span class="badge text-bg-info mb-2">Didisposisikan</span>
                        <div class="fs-3 fw-bold text-dark">{{ $hitungStatus['didisposisikan'] ?? 0 }}</div>
                        <div class="small text-muted">Menunggu dikerjakan</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pekerja.dashboard', ['status' => 'diproses']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <span class="badge text-bg-primary mb-2">Diproses</span>
                        <div class="fs-3 fw-bold text-dark">{{ $hitungStatus['diproses'] ?? 0 }}</div>
                        <div class="small text-muted">Sedang ditangani</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pekerja.dashboard', ['status' => 'menunggu_konfirmasi']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <span class="badge text-bg-secondary mb-2">Menunggu Konfirmasi</span>
                        <div class="fs-3 fw-bold text-dark">{{ $hitungStatus['menunggu_konfirmasi'] ?? 0 }}</div>
                        <div class="small text-muted">Menunggu warga</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="{{ route('pekerja.dashboard', ['status' => 'selesai']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <span class="badge text-bg-success mb-2">Selesai</span>
                        <div class="fs-3 fw-bold text-dark">{{ $hitungStatus['selesai'] ?? 0 }}</div>
                        <div class="small text-muted">Tuntas ditangani</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Tab & Filter --}}
    <ul class="nav nav-pills flex-wrap gap-1 mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'aktif' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'aktif']) }}">
                Tugas Aktif ({{ ($hitungStatus['didisposisikan'] ?? 0) + ($hitungStatus['diproses'] ?? 0) }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'didisposisikan' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'didisposisikan']) }}">
                Didisposisikan ({{ $hitungStatus['didisposisikan'] ?? 0 }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'diproses' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'diproses']) }}">
                Diproses ({{ $hitungStatus['diproses'] ?? 0 }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'menunggu_konfirmasi' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'menunggu_konfirmasi']) }}">
                Menunggu Konfirmasi ({{ $hitungStatus['menunggu_konfirmasi'] ?? 0 }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'selesai' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'selesai']) }}">
                Selesai ({{ $hitungStatus['selesai'] ?? 0 }})
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $filterStatus === 'semua' ? 'active' : 'bg-white border' }}" href="{{ route('pekerja.dashboard', ['status' => 'semua']) }}">
                Semua Wilayah
            </a>
        </li>
    </ul>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('pekerja.dashboard') }}" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $filterStatus }}">
                <div class="col-md-9">
                    <label for="q" class="form-label small fw-semibold">Pencarian Tiket Kelurahan {{ $user->kelurahan->nama_kelurahan }}</label>
                    <input
                        type="text"
                        class="form-control"
                        id="q"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nomor tiket, judul pengaduan, atau alamat kejadian..."
                    >
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1">
                        <i class="bi bi-search me-1"></i>Cari
                    </button>
                    <a href="{{ route('pekerja.dashboard', ['status' => $filterStatus]) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Tiket</th>
                        <th>Judul & Lokasi</th>
                        <th>Kategori & Tag</th>
                        <th>Petugas</th>
                        <th class="text-center">Status</th>
                        <th>Diperbarui</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengaduans as $item)
                        <tr>
                            <td class="fw-semibold text-primary text-nowrap">{{ $item->nomor_tiket ?? '-' }}</td>
                            <td>
                                <div class="fw-semibold">{{ $item->judul_pengaduan }}</div>
                                <div class="small text-muted">{{ $item->alamat_kejadian }}</div>
                            </td>
                            <td>
                                <div class="small fw-medium">{{ $item->kategori?->nama_kategori ?? '-' }}</div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach ($item->tags as $tag)
                                        <span class="badge text-bg-light border">{{ $tag->nama_tag }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="small">{{ $item->pekerja?->nama_lengkap ?? '-' }}</td>
                            <td class="text-center">
                                <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                            </td>
                            <td class="small text-muted text-nowrap">
                                {{ $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('pekerja.pengaduan.show', $item) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-wrench me-1"></i>Tangani
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Tidak ada tiket pada daftar ini untuk Kelurahan {{ $user->kelurahan->nama_kelurahan }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pengaduans->hasPages())
            <div class="card-footer bg-white">
                {{ $pengaduans->links() }}
            </div>
        @endif
    </div>
@endif
@endsection

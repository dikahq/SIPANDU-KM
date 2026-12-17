@extends('layouts.app')

@section('title', 'Antrean Verifikasi & Pengaduan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Verifikasi & Pengelolaan Tiket Pengaduan</h1>
        <p class="text-muted small mb-0">Periksa laporan masuk, koreksi kelurahan jika perlu, disposisikan ke wilayah, atau tolak dengan alasan jelas.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-speedometer2 me-1"></i>Dashboard Ringkasan
    </a>
</div>

{{-- Tab Status --}}
<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $status === 'semua' ? 'active' : 'bg-white border' }}" href="{{ route('admin.pengaduan.index', ['status' => 'semua']) }}">
            Semua <span class="badge text-bg-light ms-1">{{ $totalSemua }}</span>
        </a>
    </li>
    @foreach ($statusLabels as $key => $label)
        <li class="nav-item">
            <a class="nav-link {{ $status === $key ? 'active' : 'bg-white border' }}" href="{{ route('admin.pengaduan.index', ['status' => $key]) }}">
                {{ $label }}
                <span class="badge {{ $status === $key ? 'text-bg-light' : \App\Models\Pengaduan::badgeClassStatus($key) }} ms-1">
                    {{ $hitungStatus[$key] ?? 0 }}
                </span>
            </a>
        </li>
    @endforeach
</ul>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.pengaduan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-4">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input
                    type="text"
                    class="form-control"
                    id="q"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Nomor tiket, judul, alamat, nama/NIK warga..."
                >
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
                <label for="id_kategori" class="form-label small fw-semibold">Kategori</label>
                <select class="form-select" id="id_kategori" name="id_kategori">
                    <option value="">Semua</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id_kategori }}" @selected((string) $kategoriId === (string) $kat->id_kategori)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="{{ route('admin.pengaduan.index', ['status' => $status]) }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Judul & Pelapor</th>
                    <th>Wilayah</th>
                    <th>Kategori & Tag</th>
                    <th class="text-center">Status</th>
                    <th>Tanggal Masuk</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengaduans as $item)
                    <tr>
                        <td class="fw-semibold text-primary text-nowrap">{{ $item->nomor_tiket ?? '-' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->judul_pengaduan }}</div>
                            <div class="small text-muted">Pelapor: {{ $item->warga?->nama_lengkap ?? '-' }}</div>
                        </td>
                        <td class="small">
                            <div>Kel. {{ $item->kelurahan?->nama_kelurahan ?? '-' }}</div>
                            <div class="text-muted">Kec. {{ $item->kelurahan?->kecamatan?->nama_kecamatan ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="small fw-medium">{{ $item->kategori?->nama_kategori ?? '-' }}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                @foreach ($item->tags as $tag)
                                    <span class="badge text-bg-light border">{{ $tag->nama_tag }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                        </td>
                        <td class="small text-muted text-nowrap">
                            {{ $item->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.pengaduan.show', $item) }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-search me-1"></i>Periksa
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Tidak ada tiket pada antrean ini.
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
@endsection

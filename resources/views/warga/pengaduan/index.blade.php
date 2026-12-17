@extends('layouts.app')

@section('title', 'Daftar Tiket Saya')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Daftar Tiket Pengaduan Saya</h1>
        <p class="text-muted small mb-0">
            Kuota laporan hari ini: <strong>{{ $tiketHariIni }} / {{ $batasHarian }}</strong> tiket.
        </p>
    </div>
    <a href="{{ route('warga.pengaduan.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan Baru
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('warga.pengaduan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold">Pencarian</label>
                <input
                    type="text"
                    class="form-control"
                    id="q"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nomor tiket, judul, atau alamat kejadian..."
                >
            </div>
            <div class="col-md-4">
                <label for="status" class="form-label small fw-semibold">Filter Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    @foreach ($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
                <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Judul & Alamat</th>
                    <th>Wilayah</th>
                    <th>Kategori & Tag</th>
                    <th class="text-center">Status</th>
                    <th>Tanggal</th>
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
                            @if ($item->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
                                <div class="small text-warning-emphasis fw-semibold mt-1">Perlu konfirmasi</div>
                            @elseif ($item->rating_warga !== null)
                                <div class="small text-warning mt-1">
                                    {{ $item->rating_warga }}/5 <i class="bi bi-star-fill"></i>
                                </div>
                            @endif
                        </td>
                        <td class="small text-muted text-nowrap">
                            {{ $item->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('warga.pengaduan.show', $item) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i>Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada tiket pengaduan yang sesuai.</td>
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

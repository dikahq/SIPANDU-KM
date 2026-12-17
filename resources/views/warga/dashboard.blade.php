@extends('layouts.app')

@section('title', 'Dashboard Warga')

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge text-bg-primary mb-2">Portal Warga</span>
                <h1 class="h4 fw-bold mb-1">Halo, {{ $user->nama_lengkap }}</h1>
                <p class="text-muted mb-0">
                    NIK: {{ $user->nik }} &bull; Kuota laporan hari ini:
                    <strong>{{ $ringkasan['tiketHariIni'] }} / {{ $ringkasan['batasHarian'] }}</strong> tiket
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('warga.pengaduan.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan
                </a>
                <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-ticket-detailed me-1"></i>Daftar Tiket Saya
                </a>
            </div>
        </div>
    </div>
</div>

@if ($ringkasan['menungguKonfirmasi'] > 0)
    <div class="alert alert-warning border-warning shadow-sm mb-4" role="alert">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1 text-dark">
                    <i class="bi bi-bell-fill me-2 text-warning-emphasis"></i>
                    Perhatian: {{ $ringkasan['menungguKonfirmasi'] }} Tiket Menunggu Konfirmasi Anda
                </h2>
                <p class="small mb-0 text-dark">
                    Penanganan lapangan telah selesai. Anda memiliki waktu <strong>72 jam</strong> sejak petugas menyelesaikan laporan untuk melakukan <strong>Konfirmasi Selesai + Rating</strong> atau mengajukan <strong>Reopen</strong> (maksimal 2 kali). Jika melewati 72 jam, tiket otomatis ditutup selesai tanpa rating.
                </p>
            </div>
            <a href="{{ route('warga.pengaduan.index', ['status' => \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI]) }}" class="btn btn-sm btn-warning fw-semibold text-nowrap">
                Lihat Semua ({{ $ringkasan['menungguKonfirmasi'] }})
            </a>
        </div>

        <div class="list-group">
            @foreach ($tiketMenungguKonfirmasi as $tiketKonfirmasi)
                <div class="list-group-item d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <div class="fw-semibold">
                            <span class="text-primary">{{ $tiketKonfirmasi->nomor_tiket }}</span> &mdash; {{ $tiketKonfirmasi->judul_pengaduan }}
                        </div>
                        <div class="small text-muted">
                            Kel. {{ $tiketKonfirmasi->kelurahan?->nama_kelurahan ?? '-' }} &bull;
                            Petugas: {{ $tiketKonfirmasi->pekerja?->nama_lengkap ?? '-' }} &bull;
                            Reopen terpakai: {{ $tiketKonfirmasi->jumlah_reopen }} / {{ \App\Services\PengaduanService::BATAS_REOPEN }}
                            @if ($tiketKonfirmasi->batas_konfirmasi)
                                &bull; Batas 72 jam:
                                <strong class="{{ $tiketKonfirmasi->lewat_batas_konfirmasi ? 'text-danger' : 'text-dark' }}">
                                    {{ $tiketKonfirmasi->batas_konfirmasi->format('d/m/Y H:i') }} WIB
                                    @if (! $tiketKonfirmasi->lewat_batas_konfirmasi)
                                        ({{ $tiketKonfirmasi->batas_konfirmasi->diffForHumans() }})
                                    @else
                                        (Batas waktu berakhir)
                                    @endif
                                </strong>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('warga.pengaduan.show', $tiketKonfirmasi) }}" class="btn btn-sm btn-primary text-nowrap">
                        <i class="bi bi-check2-circle me-1"></i>Konfirmasi / Reopen
                    </a>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Tiket</div>
                <div class="fs-3 fw-bold">{{ $ringkasan['totalTiket'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Sedang Berjalan</div>
                <div class="fs-3 fw-bold text-primary">{{ $ringkasan['tiketAktif'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('warga.pengaduan.index', ['status' => \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI]) }}" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100 {{ $ringkasan['menungguKonfirmasi'] > 0 ? 'border border-warning' : '' }}">
                <div class="card-body">
                    <div class="text-muted small">Menunggu Konfirmasi</div>
                    <div class="fs-3 fw-bold text-warning-emphasis">{{ $ringkasan['menungguKonfirmasi'] }}</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Selesai</div>
                <div class="fs-3 fw-bold text-success">{{ $ringkasan['tiketSelesai'] }}</div>
                <div class="small text-muted">Ditolak: {{ $ringkasan['tiketDitolak'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Pengaduan Terbaru Saya</h2>
        <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nomor Tiket</th>
                    <th>Judul Pengaduan</th>
                    <th>Wilayah</th>
                    <th>Kategori</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tiketTerbaru as $tiket)
                    <tr>
                        <td class="fw-semibold text-primary">{{ $tiket->nomor_tiket ?? '-' }}</td>
                        <td>{{ $tiket->judul_pengaduan }}</td>
                        <td class="small text-muted">
                            Kel. {{ $tiket->kelurahan?->nama_kelurahan ?? '-' }}<br>
                            Kec. {{ $tiket->kelurahan?->kecamatan?->nama_kecamatan ?? '-' }}
                        </td>
                        <td class="small">{{ $tiket->kategori?->nama_kategori ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $tiket->statusBadgeClass() }}">{{ $tiket->statusLabel() }}</span>
                            @if ($tiket->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
                                <div class="small text-warning-emphasis fw-semibold mt-1">Perlu konfirmasi</div>
                            @elseif ($tiket->rating_warga !== null)
                                <div class="small text-warning mt-1">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $tiket->rating_warga ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </div>
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('warga.pengaduan.show', $tiket) }}" class="btn btn-sm {{ $tiket->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI ? 'btn-warning' : 'btn-outline-primary' }}">
                                {{ $tiket->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI ? 'Konfirmasi' : 'Detail' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada pengaduan yang Anda kirim.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

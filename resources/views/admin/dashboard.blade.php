@extends('layouts.app')

@section('title', 'Dashboard Admin Kota')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Dashboard Admin Kota</h1>
        <p class="text-muted small mb-0">Selamat datang, {{ $user->nama_lengkap }}. Pantau ringkasan tiket, beban kelurahan, dan master data.</p>
    </div>
    <a href="{{ route('admin.pengaduan.index') }}" class="btn btn-primary">
        <i class="bi bi-inbox me-1"></i>Buka Antrean Verifikasi ({{ $jumlahPerStatus['menunggu_verifikasi']['total'] ?? 0 }})
    </a>
</div>

@if ($summary['kelurahanTanpaPekerja'] > 0)
    <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Terdapat <strong>{{ $summary['kelurahanTanpaPekerja'] }} kelurahan aktif</strong> yang belum memiliki pekerja wilayah aktif (disposisi tiket ke kelurahan tersebut akan ditolak sesuai BR-06).
        </div>
        <a href="{{ route('admin.pekerja.create') }}" class="btn btn-sm btn-warning fw-semibold">Tambah Pekerja</a>
    </div>
@endif

{{-- Ringkasan Jumlah Tiket per Status --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Ringkasan Jumlah Tiket per Status (Total: {{ $totalPengaduan }})</h2>
        <a href="{{ route('admin.pengaduan.index', ['status' => 'semua']) }}" class="btn btn-sm btn-outline-secondary">Semua Tiket</a>
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach ($jumlahPerStatus as $statusKey => $info)
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('admin.pengaduan.index', ['status' => $statusKey]) }}" class="text-decoration-none">
                        <div class="border rounded p-3 h-100 bg-light-subtle">
                            <div class="mb-2">
                                <span class="badge {{ $info['badge'] }}">{{ $info['label'] }}</span>
                            </div>
                            <div class="fs-3 fw-bold text-dark">{{ $info['total'] }}</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Beban Tiap Kelurahan --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Beban Tiket Aktif Tiap Kelurahan (Didisposisikan + Diproses vs Kuota)</h2>
        <a href="{{ route('admin.kelurahan.index') }}" class="btn btn-sm btn-outline-secondary">Atur Kuota Kelurahan</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Kelurahan</th>
                    <th>Kecamatan</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Pekerja Aktif</th>
                    <th class="text-center">Didisposisikan</th>
                    <th class="text-center">Diproses</th>
                    <th style="min-width: 190px;">Beban Aktif / Kuota</th>
                    <th class="text-center">Total Tiket</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bebanKelurahan as $kel)
                    @php
                        $persen = $kel->kuota_tiket_aktif > 0
                            ? min(100, (int) round(($kel->beban_aktif_count / $kel->kuota_tiket_aktif) * 100))
                            : 100;
                        $barClass = $kel->beban_aktif_count >= $kel->kuota_tiket_aktif
                            ? 'bg-danger'
                            : ($persen >= 75 ? 'bg-warning' : 'bg-success');
                    @endphp
                    <tr>
                        <td class="fw-semibold">{{ $kel->nama_kelurahan }}</td>
                        <td class="small">{{ $kel->kecamatan?->nama_kecamatan ?? '-' }}</td>
                        <td class="text-center">
                            @if ($kel->isAktif())
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($kel->pekerja_aktif_count > 0)
                                <span class="badge text-bg-info">{{ $kel->pekerja_aktif_count }} pekerja</span>
                            @else
                                <span class="badge text-bg-warning">0 pekerja (BR-06)</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $kel->didisposisikan_count }}</td>
                        <td class="text-center">{{ $kel->diproses_count }}</td>
                        <td>
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $kel->beban_aktif_count }} / {{ $kel->kuota_tiket_aktif }}</span>
                                @if ($kel->beban_aktif_count >= $kel->kuota_tiket_aktif)
                                    <span class="text-danger fw-semibold">Penuh (BR-07)</span>
                                @else
                                    <span class="text-muted">{{ $persen }}%</span>
                                @endif
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ $persen }}%;"></div>
                            </div>
                        </td>
                        <td class="text-center fw-semibold">{{ $kel->total_tiket_count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">Belum ada data kelurahan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Ringkasan Master Data --}}
<div class="row g-3">
    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Kecamatan</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalKecamatan'] }}</div>
                        <div class="small text-success">{{ $summary['kecamatanAktif'] }} aktif</div>
                    </div>
                    <span class="badge text-bg-primary p-2"><i class="bi bi-map fs-5"></i></span>
                </div>
                <a href="{{ route('admin.kecamatan.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100">Kelola Kecamatan</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Kelurahan</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalKelurahan'] }}</div>
                        <div class="small text-success">{{ $summary['kelurahanAktif'] }} aktif</div>
                    </div>
                    <span class="badge text-bg-info p-2"><i class="bi bi-geo-alt fs-5"></i></span>
                </div>
                <a href="{{ route('admin.kelurahan.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100">Kelola Kelurahan & Kuota</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Kategori Aduan</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalKategori'] }}</div>
                        <div class="small text-success">{{ $summary['kategoriAktif'] }} aktif</div>
                    </div>
                    <span class="badge text-bg-success p-2"><i class="bi bi-tags fs-5"></i></span>
                </div>
                <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100">Kelola Kategori</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Tag Masalah</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalTag'] }}</div>
                        <div class="small text-success">{{ $summary['tagAktif'] }} aktif</div>
                    </div>
                    <span class="badge text-bg-warning p-2"><i class="bi bi-bookmark-star fs-5"></i></span>
                </div>
                <a href="{{ route('admin.tag.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100">Kelola Tag Masalah</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Pekerja Wilayah</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalPekerja'] }}</div>
                        <div class="small text-success">{{ $summary['pekerjaAktif'] }} aktif</div>
                    </div>
                    <span class="badge text-bg-secondary p-2"><i class="bi bi-person-badge fs-5"></i></span>
                </div>
                <a href="{{ route('admin.pekerja.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100">Kelola Akun Pekerja</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small">Warga Terdaftar</div>
                        <div class="fs-3 fw-bold">{{ $summary['totalWarga'] }}</div>
                        <div class="small text-muted">Akun pelapor terdaftar</div>
                    </div>
                    <span class="badge text-bg-dark p-2"><i class="bi bi-people fs-5"></i></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

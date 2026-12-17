@extends('layouts.app')

@section('title', 'Penanganan Tiket ' . ($pengaduan->nomor_tiket ?? ''))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 fw-bold mb-0">{{ $pengaduan->nomor_tiket ?? 'Tiket #' . $pengaduan->id_pengaduan }}</h1>
            <span class="badge {{ $pengaduan->statusBadgeClass() }} fs-6">{{ $pengaduan->statusLabel() }}</span>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Kelurahan {{ $pengaduan->kelurahan?->nama_kelurahan ?? '-' }} &bull;
            Dibuat {{ $pengaduan->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
        </p>
    </div>
    <a href="{{ route('pekerja.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard Wilayah
    </a>
</div>

<div class="row g-4">
    {{-- Kolom Kiri: Detail, Foto Awal, Timeline --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-file-text me-2 text-primary"></i>Informasi Pengaduan</h2>
            </div>
            <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $pengaduan->judul_pengaduan }}</h3>

                <dl class="row small mb-3">
                    <dt class="col-sm-4 text-muted">Pelapor</dt>
                    <dd class="col-sm-8">{{ $pengaduan->warga?->nama_lengkap ?? '-' }} ({{ $pengaduan->warga?->no_telepon ?? '-' }})</dd>

                    <dt class="col-sm-4 text-muted">Wilayah Tugas</dt>
                    <dd class="col-sm-8">
                        Kel. {{ $pengaduan->kelurahan?->nama_kelurahan ?? '-' }} /
                        Kec. {{ $pengaduan->kelurahan?->kecamatan?->nama_kecamatan ?? '-' }}
                    </dd>

                    <dt class="col-sm-4 text-muted">Alamat Kejadian</dt>
                    <dd class="col-sm-8">{{ $pengaduan->alamat_kejadian }}</dd>

                    <dt class="col-sm-4 text-muted">Kategori</dt>
                    <dd class="col-sm-8">
                        {{ $pengaduan->kategori?->nama_kategori ?? '-' }}
                        @if ($pengaduan->kategori)
                            <span class="text-muted">(SLA: {{ $pengaduan->kategori->estimasi_sla_hari }} hari)</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Tag Masalah</dt>
                    <dd class="col-sm-8">
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($pengaduan->tags as $tag)
                                <span class="badge text-bg-light border">{{ $tag->nama_tag }} ({{ ucfirst($tag->tingkat_urgensi) }})</span>
                            @endforeach
                        </div>
                    </dd>

                    <dt class="col-sm-4 text-muted">Pekerja Ditugaskan</dt>
                    <dd class="col-sm-8 mb-0">{{ $pengaduan->pekerja?->nama_lengkap ?? '-' }}</dd>
                </dl>

                <hr>

                <div class="fw-semibold small text-muted mb-1">Kronologi Kejadian</div>
                <p class="mb-0" style="white-space: pre-line;">{{ $pengaduan->deskripsi_aduan }}</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-camera me-2 text-primary"></i>Foto Bukti Awal</h2>
            </div>
            <div class="card-body text-center">
                @if ($pengaduan->foto_bukti_awal)
                    <a href="{{ asset('storage/' . $pengaduan->foto_bukti_awal) }}" target="_blank" rel="noopener">
                        <img
                            src="{{ asset('storage/' . $pengaduan->foto_bukti_awal) }}"
                            alt="Foto bukti awal {{ $pengaduan->nomor_tiket }}"
                            class="img-fluid rounded border"
                            style="max-height: 360px;"
                        >
                    </a>
                @else
                    <p class="text-muted small mb-0">Tidak ada foto bukti awal.</p>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Timeline Riwayat Status</h2>
            </div>
            <div class="card-body">
                @forelse ($pengaduan->riwayatStatus as $riwayat)
                    <div class="border-start border-2 border-primary ps-3 pb-3 {{ $loop->last ? 'pb-0' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="badge {{ \App\Models\Pengaduan::badgeClassStatus($riwayat->status_baru) }}">
                                {{ \App\Models\Pengaduan::labelStatus($riwayat->status_baru) }}
                            </span>
                            <span class="small text-muted">{{ $riwayat->waktu_perubahan?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                        </div>
                        <div class="small text-muted mb-1">
                            @if ($riwayat->status_sebelumnya)
                                Dari <strong>{{ \App\Models\Pengaduan::labelStatus($riwayat->status_sebelumnya) }}</strong> &rarr;
                            @endif
                            Oleh: <strong>{{ $riwayat->aktor?->nama_lengkap ?? 'Sistem' }}</strong>
                        </div>
                        @if ($riwayat->catatan_tindakan)
                            <div class="small bg-light rounded p-2 mb-2">{{ $riwayat->catatan_tindakan }}</div>
                        @endif
                        @if ($riwayat->foto_bukti_tindakan)
                            <div class="mt-2">
                                <a href="{{ asset('storage/' . $riwayat->foto_bukti_tindakan) }}" target="_blank" rel="noopener">
                                    <img
                                        src="{{ asset('storage/' . $riwayat->foto_bukti_tindakan) }}"
                                        alt="Foto bukti tindakan"
                                        class="img-thumbnail"
                                        style="max-height: 150px;"
                                    >
                                </a>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted small mb-0">Belum ada riwayat status.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: Aksi Pekerja Wilayah --}}
    <div class="col-lg-5">
        @if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_DIDISPOSISIKAN)
            {{-- Mulai Proses --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0 text-primary"><i class="bi bi-play-circle me-2"></i>Mulai Proses Penanganan</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Klik tombol di bawah untuk mulai mengerjakan tiket ini di lapangan. Nama Anda akan tercatat sebagai pekerja yang menangani tiket.
                    </p>
                    <form action="{{ route('pekerja.pengaduan.mulai-proses', $pengaduan) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="catatan_mulai" class="form-label small fw-semibold">Catatan Awal (Opsional)</label>
                            <textarea
                                class="form-control"
                                id="catatan_mulai"
                                name="catatan_mulai"
                                rows="2"
                                placeholder="Misal: Tim menuju lokasi untuk pengecekan..."
                            >{{ old('catatan_mulai') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-tools me-1"></i>Mulai Proses
                        </button>
                    </form>
                </div>
            </div>

            {{-- Retur ke Admin (BR-08) --}}
            <div class="card border-warning border-opacity-50 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0 text-warning-emphasis"><i class="bi bi-arrow-return-left me-2"></i>Retur ke Admin Kota (BR-08)</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Pekerja tidak dapat memindahkan tiket langsung ke kelurahan lain. Jika lokasi tidak sesuai wilayah Anda, retur tiket ke Admin Kota disertai catatan jelas.
                    </p>
                    <form action="{{ route('pekerja.pengaduan.retur', $pengaduan) }}" method="POST" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="catatan_retur" class="form-label small fw-semibold">Catatan Alasan Retur (Wajib)</label>
                            <textarea
                                class="form-control @error('catatan_retur') is-invalid @enderror"
                                id="catatan_retur"
                                name="catatan_retur"
                                rows="3"
                                maxlength="1000"
                                placeholder="Jelaskan alasan retur, misal: Lokasi kejadian berada di wilayah Kel. Mekar Jaya..."
                                required
                            >{{ old('catatan_retur') }}</textarea>
                            @error('catatan_retur')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-warning w-100 fw-semibold" onclick="return confirm('Retur tiket ini kembali ke Admin Kota?');">
                            <i class="bi bi-arrow-return-left me-1"></i>Retur Tiket
                        </button>
                    </form>
                </div>
            </div>
        @elseif ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_DIPROSES)
            {{-- Selesaikan dengan Foto Bukti & Catatan (BR-09) --}}
            <div class="card border-success border-opacity-50 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0 text-success"><i class="bi bi-check2-square me-2"></i>Selesaikan Pekerjaan (BR-09)</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Unggah foto bukti hasil penanganan dan catatan tindakan agar warga dapat melakukan konfirmasi penyelesaian.
                    </p>
                    <form action="{{ route('pekerja.pengaduan.selesaikan', $pengaduan) }}" method="POST" enctype="multipart/form-data" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="foto_bukti_tindakan" class="form-label small fw-semibold">Foto Bukti Penyelesaian (Wajib)</label>
                            <input
                                type="file"
                                class="form-control @error('foto_bukti_tindakan') is-invalid @enderror"
                                id="foto_bukti_tindakan"
                                name="foto_bukti_tindakan"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                required
                            >
                            <div class="form-text">Format JPG, JPEG, atau PNG, maksimal 2 MB.</div>
                            @error('foto_bukti_tindakan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="catatan_penyelesaian" class="form-label small fw-semibold">Catatan Penyelesaian (Wajib)</label>
                            <textarea
                                class="form-control @error('catatan_penyelesaian') is-invalid @enderror"
                                id="catatan_penyelesaian"
                                name="catatan_penyelesaian"
                                rows="3"
                                maxlength="1000"
                                placeholder="Jelaskan tindakan perbaikan yang telah dilakukan..."
                                required
                            >{{ old('catatan_penyelesaian') }}</textarea>
                            @error('catatan_penyelesaian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Kirim Bukti & Tandai Selesai
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-2">Informasi Status</h2>
                    <p class="small text-muted mb-0">
                        Tiket saat ini berstatus <strong>{{ $pengaduan->statusLabel() }}</strong>. Tidak ada tindakan lapangan yang diperlukan saat ini.
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

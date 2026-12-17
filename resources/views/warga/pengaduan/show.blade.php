@extends('layouts.app')

@section('title', 'Detail Tiket ' . ($pengaduan->nomor_tiket ?? ''))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 fw-bold mb-0">{{ $pengaduan->nomor_tiket ?? 'Tiket #' . $pengaduan->id_pengaduan }}</h1>
            <span class="badge {{ $pengaduan->statusBadgeClass() }} fs-6">{{ $pengaduan->statusLabel() }}</span>
            @if ($pengaduan->jumlah_reopen > 0)
                <span class="badge text-bg-light border">Reopen: {{ $pengaduan->jumlah_reopen }}x</span>
            @endif
        </div>
        <p class="text-muted small mb-0 mt-1">
            Dibuat pada {{ $pengaduan->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
        </p>
    </div>
    <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Tiket
    </a>
</div>

@if ($errors->has('umum'))
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first('umum') }}
    </div>
@endif

@if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
    <div class="alert alert-warning border-warning mb-4">
        <div class="fw-bold mb-1">
            <i class="bi bi-hourglass-split me-1"></i>Tindakan Anda Diperlukan: Konfirmasi Selesai atau Ajukan Reopen
        </div>
        <div class="small">
            Petugas telah menyelesaikan penanganan dan mengunggah bukti.
            @if ($batasKonfirmasi)
                Batas waktu konfirmasi 72 jam: <strong>{{ $batasKonfirmasi->format('d M Y, H:i') }} WIB</strong>.
            @endif
            Sisa kuota reopen Anda: <strong>{{ $sisaReopen }} / {{ \App\Services\PengaduanService::BATAS_REOPEN }} kali</strong>.
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-file-text me-2 text-primary"></i>Informasi Pengaduan</h2>
            </div>
            <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $pengaduan->judul_pengaduan }}</h3>

                <dl class="row small mb-3">
                    <dt class="col-sm-4 text-muted">Kecamatan / Kelurahan</dt>
                    <dd class="col-sm-8">
                        Kec. {{ $pengaduan->kelurahan?->kecamatan?->nama_kecamatan ?? '-' }} /
                        Kel. {{ $pengaduan->kelurahan?->nama_kelurahan ?? '-' }}
                    </dd>

                    <dt class="col-sm-4 text-muted">Alamat Kejadian</dt>
                    <dd class="col-sm-8">{{ $pengaduan->alamat_kejadian }}</dd>

                    <dt class="col-sm-4 text-muted">Kategori</dt>
                    <dd class="col-sm-8">
                        {{ $pengaduan->kategori?->nama_kategori ?? '-' }}
                        @if ($pengaduan->kategori)
                            <span class="text-muted">(Estimasi SLA: {{ $pengaduan->kategori->estimasi_sla_hari }} hari)</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Tag Masalah</dt>
                    <dd class="col-sm-8">
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($pengaduan->tags as $tag)
                                @php
                                    $urgensiClass = match ($tag->tingkat_urgensi) {
                                        'tinggi' => 'text-bg-danger',
                                        'sedang' => 'text-bg-warning',
                                        default => 'text-bg-info',
                                    };
                                @endphp
                                <span class="badge {{ $urgensiClass }}">{{ $tag->nama_tag }}</span>
                            @endforeach
                        </div>
                    </dd>

                    <dt class="col-sm-4 text-muted">Petugas Wilayah</dt>
                    <dd class="col-sm-8">{{ $pengaduan->pekerja?->nama_lengkap ?? 'Belum didisposisikan' }}</dd>

                    <dt class="col-sm-4 text-muted">Jumlah Reopen</dt>
                    <dd class="col-sm-8">{{ $pengaduan->jumlah_reopen }} / {{ \App\Services\PengaduanService::BATAS_REOPEN }} kali</dd>

                    @if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_SELESAI)
                        <dt class="col-sm-4 text-muted">Rating Kepuasan</dt>
                        <dd class="col-sm-8 mb-0">
                            @if ($pengaduan->rating_warga !== null)
                                <span class="text-warning me-1">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="bi {{ $i <= $pengaduan->rating_warga ? 'bi-star-fill' : 'bi-star' }}"></i>
                                    @endfor
                                </span>
                                <strong>({{ $pengaduan->rating_warga }} / 5)</strong>
                            @else
                                <span class="text-muted">Ditutup otomatis tanpa rating (lewat 72 jam)</span>
                            @endif
                        </dd>
                    @endif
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
                            style="max-height: 380px;"
                        >
                    </a>
                    <div class="small text-muted mt-2">Klik gambar untuk membuka ukuran penuh.</div>
                @else
                    <p class="text-muted small mb-0">Foto bukti awal tidak tersedia.</p>
                @endif
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Timeline Riwayat Status</h2>
            </div>
            <div class="card-body">
                @forelse ($pengaduan->riwayatStatus as $riwayat)
                    <div class="border-start border-2 border-primary ps-3 pb-3 position-relative {{ $loop->last ? 'pb-0' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <span class="badge {{ \App\Models\Pengaduan::badgeClassStatus($riwayat->status_baru) }}">
                                {{ \App\Models\Pengaduan::labelStatus($riwayat->status_baru) }}
                            </span>
                            <span class="small text-muted text-nowrap">
                                {{ $riwayat->waktu_perubahan?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            </span>
                        </div>

                        <div class="small text-muted mb-1">
                            @if ($riwayat->status_sebelumnya)
                                Dari <strong>{{ \App\Models\Pengaduan::labelStatus($riwayat->status_sebelumnya) }}</strong> &rarr;
                            @endif
                            Oleh: <strong>{{ $riwayat->aktor?->nama_lengkap ?? 'Sistem' }}</strong>
                            @if ($riwayat->aktor)
                                ({{ $riwayat->aktor->roleLabel() }})
                            @endif
                        </div>

                        @if ($riwayat->catatan_tindakan)
                            <div class="small bg-light rounded p-2 mb-2">
                                {{ $riwayat->catatan_tindakan }}
                            </div>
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
                    <p class="text-muted small mb-0">Belum ada catatan riwayat status.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            @if ($sudahLewatBatasKonfirmasi)
                <div class="alert alert-danger shadow-sm mb-4">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                    Batas waktu konfirmasi 72 jam telah berakhir. Tiket akan ditutup otomatis oleh sistem tanpa rating.
                </div>
            @else
                {{-- Form Konfirmasi Selesai + Rating 1-5 --}}
                <div class="card border-success border-opacity-50 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0 text-success">
                            <i class="bi bi-check2-circle me-2"></i>Konfirmasi Selesai & Beri Rating
                        </h2>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted">
                            Jika penanganan petugas sudah sesuai, konfirmasikan penyelesaian dan berikan rating kepuasan (1&ndash;5 bintang).
                        </p>
                        <form action="{{ route('warga.pengaduan.konfirmasi-selesai', $pengaduan) }}" method="POST" novalidate>
                            @csrf
                            <div class="mb-3">
                                <label class="form-label small fw-semibold d-block">Rating Kepuasan (1&ndash;5)</label>
                                <div class="d-flex flex-wrap gap-2">
                                    @for ($bintang = 1; $bintang <= 5; $bintang++)
                                        <div class="form-check form-check-inline">
                                            <input
                                                class="form-check-input @error('rating_warga') is-invalid @enderror"
                                                type="radio"
                                                name="rating_warga"
                                                id="rating_{{ $bintang }}"
                                                value="{{ $bintang }}"
                                                @checked((int) old('rating_warga') === $bintang)
                                                required
                                            >
                                            <label class="form-check-label small" for="rating_{{ $bintang }}">
                                                {{ $bintang }} <i class="bi bi-star-fill text-warning"></i>
                                            </label>
                                        </div>
                                    @endfor
                                </div>
                                @error('rating_warga')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="catatan_konfirmasi" class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                                <textarea
                                    class="form-control @error('catatan_konfirmasi') is-invalid @enderror"
                                    id="catatan_konfirmasi"
                                    name="catatan_konfirmasi"
                                    rows="2"
                                    maxlength="500"
                                    placeholder="Ulasan singkat hasil penanganan..."
                                >{{ old('catatan_konfirmasi') }}</textarea>
                                @error('catatan_konfirmasi')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-success w-100 fw-semibold">
                                <i class="bi bi-check-circle me-1"></i>Konfirmasi Selesai
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Form Reopen (maksimal 2 kali per BR-10) --}}
                <div class="card border-warning border-opacity-50 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0 text-warning-emphasis">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Ajukan Reopen (Sisa {{ $sisaReopen }}/2)
                        </h2>
                    </div>
                    <div class="card-body">
                        @if ($bisaReopen)
                            <p class="small text-muted">
                                Jika masalah belum benar-benar terselesaikan di lapangan, ajukan reopen beserta alasan yang jelas agar petugas memproses ulang.
                            </p>
                            <form action="{{ route('warga.pengaduan.reopen', $pengaduan) }}" method="POST" novalidate>
                                @csrf
                                <div class="mb-3">
                                    <label for="alasan_reopen" class="form-label small fw-semibold">Alasan Reopen (Min. 10 karakter)</label>
                                    <textarea
                                        class="form-control @error('alasan_reopen') is-invalid @enderror"
                                        id="alasan_reopen"
                                        name="alasan_reopen"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Jelaskan kekurangan hasil pekerjaan yang perlu diperbaiki..."
                                        required
                                    >{{ old('alasan_reopen') }}</textarea>
                                    @error('alasan_reopen')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-warning w-100 fw-semibold" onclick="return confirm('Buka kembali tiket ini untuk diproses ulang petugas?');">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reopen Pengaduan
                                </button>
                            </form>
                        @else
                            <div class="alert alert-secondary small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Batas maksimal reopen (<strong>2 kali</strong>) sudah tercapai (BR-10). Anda hanya dapat melakukan konfirmasi selesai.
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @else
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-2">Status Tiket</h2>
                    <p class="small text-muted mb-0">
                        Tiket ini saat ini berstatus <strong>{{ $pengaduan->statusLabel() }}</strong>.
                        @if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_SELESAI)
                            @if ($pengaduan->rating_warga !== null)
                                Anda telah mengonfirmasi penyelesaian dengan rating <strong>{{ $pengaduan->rating_warga }}/5</strong>.
                            @else
                                Tiket ditutup otomatis oleh sistem karena melewati batas konfirmasi 72 jam tanpa rating.
                            @endif
                        @endif
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

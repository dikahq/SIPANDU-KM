@extends('layouts.app')

@section('title', 'Verifikasi Tiket ' . ($pengaduan->nomor_tiket ?? ''))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 fw-bold mb-0">{{ $pengaduan->nomor_tiket ?? 'Tiket #' . $pengaduan->id_pengaduan }}</h1>
            <span class="badge {{ $pengaduan->statusBadgeClass() }} fs-6">{{ $pengaduan->statusLabel() }}</span>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Masuk pada {{ $pengaduan->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
        </p>
    </div>
    <a href="{{ route('admin.pengaduan.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Antrean
    </a>
</div>

<div class="row g-4">
    {{-- Kolom Kiri: Detail, Foto, Timeline --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-file-text me-2 text-primary"></i>Detail Pengaduan & Pelapor</h2>
            </div>
            <div class="card-body">
                <h3 class="h5 fw-bold mb-3">{{ $pengaduan->judul_pengaduan }}</h3>

                <dl class="row small mb-3">
                    <dt class="col-sm-4 text-muted">Nama Pelapor</dt>
                    <dd class="col-sm-8">{{ $pengaduan->warga?->nama_lengkap ?? '-' }} (NIK: {{ $pengaduan->warga?->nik ?? '-' }})</dd>

                    <dt class="col-sm-4 text-muted">Kontak Pelapor</dt>
                    <dd class="col-sm-8">{{ $pengaduan->warga?->no_telepon ?? '-' }} &bull; {{ $pengaduan->warga?->email ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Wilayah Saat Ini</dt>
                    <dd class="col-sm-8">
                        Kec. {{ $pengaduan->kelurahan?->kecamatan?->nama_kecamatan ?? '-' }} /
                        <strong>Kel. {{ $pengaduan->kelurahan?->nama_kelurahan ?? '-' }}</strong>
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

                    <dt class="col-sm-4 text-muted">Petugas Ditugaskan</dt>
                    <dd class="col-sm-8 mb-0">{{ $pengaduan->pekerja?->nama_lengkap ?? 'Belum didisposisikan' }}</dd>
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

    {{-- Kolom Kanan: Panel Aksi Verifikasi Admin --}}
    <div class="col-lg-5">
        @if ($pengaduan->status_terkini === \App\Models\Pengaduan::STATUS_MENUNGGU_VERIFIKASI)
            {{-- 1. Koreksi Kelurahan --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-geo-alt me-2 text-info"></i>Koreksi Kelurahan (Opsional)</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Gunakan jika pelapor salah memilih kelurahan sebelum tiket didisposisikan.
                    </p>
                    <form action="{{ route('admin.pengaduan.koreksi-kelurahan', $pengaduan) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="koreksi_id_kelurahan" class="form-label small fw-semibold">Kelurahan Baru</label>
                            <select class="form-select" id="koreksi_id_kelurahan" name="id_kelurahan" required>
                                @foreach ($kelurahans as $kel)
                                    <option value="{{ $kel->id_kelurahan }}" @selected((int) $pengaduan->id_kelurahan === (int) $kel->id_kelurahan)>
                                        {{ $kel->nama_kelurahan }} - Kec. {{ $kel->kecamatan?->nama_kecamatan }}
                                        @if (! $kel->isAktif()) [Nonaktif] @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-outline-info w-100 fw-semibold">
                            <i class="bi bi-arrow-repeat me-1"></i>Simpan Koreksi Kelurahan
                        </button>
                    </form>
                </div>
            </div>

            {{-- 2. Disposisi ke Kelurahan (BR-06, BR-07) --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-send-check me-2 text-success"></i>Disposisi ke Pekerja Wilayah</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.pengaduan.disposisi', $pengaduan) }}" method="POST" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="disposisi_id_kelurahan" class="form-label small fw-semibold">Kelurahan Tujuan</label>
                            <select
                                class="form-select @error('id_kelurahan') is-invalid @enderror"
                                id="disposisi_id_kelurahan"
                                name="id_kelurahan"
                                required
                            >
                                @foreach ($kelurahans as $kel)
                                    <option value="{{ $kel->id_kelurahan }}" @selected((string) old('id_kelurahan', $pengaduan->id_kelurahan) === (string) $kel->id_kelurahan)>
                                        {{ $kel->nama_kelurahan }} (Kec. {{ $kel->kecamatan?->nama_kecamatan }})
                                        — Pekerja: {{ $kel->pekerja_aktif_count }}, Beban: {{ $kel->beban_aktif_count }}/{{ $kel->kuota_tiket_aktif }}
                                        @if (! $kel->isAktif()) [Nonaktif] @endif
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                Syarat BR-06: kelurahan aktif & punya minimal 1 pekerja aktif. Syarat BR-07: beban &lt; kuota.
                            </div>
                            @error('id_kelurahan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="disposisi_id_pekerja" class="form-label small fw-semibold">Pilih Pekerja (Opsional)</label>
                            <select
                                class="form-select @error('id_pekerja') is-invalid @enderror"
                                id="disposisi_id_pekerja"
                                name="id_pekerja"
                            >
                                <option value="">Otomatis (pekerja aktif dengan beban terendah)</option>
                            </select>
                            @error('id_pekerja')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="catatan_disposisi" class="form-label small fw-semibold">Catatan Disposisi (Opsional)</label>
                            <textarea
                                class="form-control @error('catatan_disposisi') is-invalid @enderror"
                                id="catatan_disposisi"
                                name="catatan_disposisi"
                                rows="2"
                                maxlength="500"
                                placeholder="Instruksi singkat untuk pekerja wilayah..."
                            >{{ old('catatan_disposisi') }}</textarea>
                            @error('catatan_disposisi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-success w-100 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i>Disposisikan Tiket
                        </button>
                    </form>
                </div>
            </div>

            {{-- 3. Tolak Pengaduan (BR-05) --}}
            <div class="card border-danger border-opacity-25 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0 text-danger"><i class="bi bi-x-octagon me-2"></i>Tolak Pengaduan (Final)</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.pengaduan.tolak', $pengaduan) }}" method="POST" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="alasan_penolakan" class="form-label small fw-semibold">Alasan Penolakan (Min. 20 karakter)</label>
                            <textarea
                                class="form-control @error('alasan_penolakan') is-invalid @enderror"
                                id="alasan_penolakan"
                                name="alasan_penolakan"
                                rows="3"
                                maxlength="1000"
                                placeholder="Jelaskan alasan penolakan minimal 20 karakter (BR-05)..."
                                required
                            >{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-danger w-100 fw-semibold" onclick="return confirm('Yakin menolak pengaduan ini secara final?');">
                            <i class="bi bi-x-circle me-1"></i>Tolak Pengaduan
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 fw-bold mb-2">Status Verifikasi Selesai</h2>
                    <p class="small text-muted mb-0">
                        Tiket ini saat ini berstatus <strong>{{ $pengaduan->statusLabel() }}</strong>. Koreksi kelurahan, disposisi, dan penolakan hanya tersedia saat tiket berstatus <strong>Menunggu Verifikasi</strong>.
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const kelSelect = document.getElementById('disposisi_id_kelurahan');
    const pekerjaSelect = document.getElementById('disposisi_id_pekerja');
    if (!kelSelect || !pekerjaSelect) return;

    const pekerjaMap = @json($pekerjasPerKelurahan);
    const oldPekerja = @json((string) old('id_pekerja', ''));

    function populatePekerja() {
        const list = pekerjaMap[kelSelect.value] || [];
        pekerjaSelect.innerHTML = '<option value="">Otomatis (pekerja aktif dengan beban terendah)</option>';

        list.forEach(function (item) {
            const option = document.createElement('option');
            option.value = item.id_user;
            option.textContent = item.nama_lengkap;
            if (String(oldPekerja) === String(item.id_user)) {
                option.selected = true;
            }
            pekerjaSelect.appendChild(option);
        });
    }

    kelSelect.addEventListener('change', populatePekerja);
    populatePekerja();
});
</script>
@endpush

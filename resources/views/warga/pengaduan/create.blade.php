@extends('layouts.app')

@section('title', 'Buat Pengaduan Baru')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Form Pengaduan Warga</h1>
                <p class="text-muted small mb-0">
                    Kuota pengiriman hari ini: <strong>{{ $tiketHariIni }} / {{ $batasHarian }}</strong> tiket (maksimal 3 tiket per hari kalender).
                </p>
            </div>
            <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Daftar Tiket Saya
            </a>
        </div>

        @if ($tiketHariIni >= $batasHarian)
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-octagon-fill me-2"></i>
                Anda telah mencapai batas maksimal <strong>{{ $batasHarian }} tiket baru</strong> untuk hari ini (BR-02). Silakan kirim kembali besok.
            </div>
        @endif

        @if ($errors->has('umum'))
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first('umum') }}
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('warga.pengaduan.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="id_kecamatan" class="form-label fw-semibold">Kecamatan</label>
                            <select class="form-select @error('id_kecamatan') is-invalid @enderror" id="id_kecamatan" name="id_kecamatan" required>
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach ($kecamatans as $kec)
                                    <option value="{{ $kec->id_kecamatan }}" @selected((string) old('id_kecamatan') === (string) $kec->id_kecamatan)>
                                        {{ $kec->nama_kecamatan }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_kecamatan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="id_kelurahan" class="form-label fw-semibold">Kelurahan</label>
                            <select class="form-select @error('id_kelurahan') is-invalid @enderror" id="id_kelurahan" name="id_kelurahan" required>
                                <option value="">-- Pilih Kelurahan --</option>
                                @foreach ($kelurahans as $kel)
                                    <option value="{{ $kel->id_kelurahan }}" @selected((string) old('id_kelurahan') === (string) $kel->id_kelurahan)>
                                        {{ $kel->nama_kelurahan }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_kelurahan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="id_kategori" class="form-label fw-semibold">Kategori Pengaduan</label>
                        <select class="form-select @error('id_kategori') is-invalid @enderror" id="id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($kategoris as $kat)
                                <option value="{{ $kat->id_kategori }}" @selected((string) old('id_kategori') === (string) $kat->id_kategori)>
                                    {{ $kat->nama_kategori }} (Estimasi SLA: {{ $kat->estimasi_sla_hari }} hari)
                                </option>
                            @endforeach
                        </select>
                        @error('id_kategori')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Peringatan BR-03 (dinamis via JS maupun dari validasi server) --}}
                    <div id="box-duplikat" class="alert alert-warning {{ $errors->has('konfirmasi_duplikat') ? '' : 'd-none' }} mb-3">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Peringatan Kemungkinan Laporan Serupa (BR-03)
                        </div>
                        <p id="pesan-duplikat" class="small mb-2">
                            @if ($errors->has('konfirmasi_duplikat'))
                                {{ $errors->first('konfirmasi_duplikat') }}
                            @endif
                        </p>
                        <ul id="daftar-duplikat" class="small mb-2 ps-3"></ul>
                        <div class="form-check">
                            <input
                                class="form-check-input @error('konfirmasi_duplikat') is-invalid @enderror"
                                type="checkbox"
                                value="1"
                                id="konfirmasi_duplikat"
                                name="konfirmasi_duplikat"
                                @checked(old('konfirmasi_duplikat'))
                            >
                            <label class="form-check-label fw-semibold small" for="konfirmasi_duplikat">
                                Saya sudah memeriksa nomor tiket aktif di atas dan tetap ingin mengirim pengaduan ini.
                            </label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tag Masalah <span class="text-muted fw-normal small">(pilih minimal 1 tag)</span></label>
                        <div class="border rounded p-3 @error('tags') border-danger @enderror">
                            <div class="row g-2">
                                @foreach ($tags as $tag)
                                    @php
                                        $urgensiClass = match ($tag->tingkat_urgensi) {
                                            'tinggi' => 'text-bg-danger',
                                            'sedang' => 'text-bg-warning',
                                            default => 'text-bg-info',
                                        };
                                        $oldTags = collect(old('tags', []))->map(fn ($id) => (string) $id)->all();
                                    @endphp
                                    <div class="col-sm-6 col-md-4">
                                        <div class="form-check">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="tags[]"
                                                value="{{ $tag->id_tag }}"
                                                id="tag_{{ $tag->id_tag }}"
                                                @checked(in_array((string) $tag->id_tag, $oldTags, true))
                                            >
                                            <label class="form-check-label small" for="tag_{{ $tag->id_tag }}">
                                                {{ $tag->nama_tag }}
                                                <span class="badge {{ $urgensiClass }} ms-1">{{ ucfirst($tag->tingkat_urgensi) }}</span>
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @error('tags')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                        @error('tags.*')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="judul_pengaduan" class="form-label fw-semibold">Judul Pengaduan</label>
                        <input
                            type="text"
                            class="form-control @error('judul_pengaduan') is-invalid @enderror"
                            id="judul_pengaduan"
                            name="judul_pengaduan"
                            value="{{ old('judul_pengaduan') }}"
                            maxlength="120"
                            placeholder="Ringkasan masalah, misal: Jalan berlubang di Jl. Tanjung Sari"
                            required
                        >
                        @error('judul_pengaduan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="alamat_kejadian" class="form-label fw-semibold">Alamat Kejadian</label>
                        <input
                            type="text"
                            class="form-control @error('alamat_kejadian') is-invalid @enderror"
                            id="alamat_kejadian"
                            name="alamat_kejadian"
                            value="{{ old('alamat_kejadian') }}"
                            maxlength="150"
                            placeholder="Patokan atau nama jalan lengkap lokasi kejadian"
                            required
                        >
                        @error('alamat_kejadian')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi_aduan" class="form-label fw-semibold">Kronologi / Deskripsi Aduan</label>
                        <textarea
                            class="form-control @error('deskripsi_aduan') is-invalid @enderror"
                            id="deskripsi_aduan"
                            name="deskripsi_aduan"
                            rows="4"
                            placeholder="Jelaskan kondisi dan kronologi kejadian secara jelas..."
                            required
                        >{{ old('deskripsi_aduan') }}</textarea>
                        @error('deskripsi_aduan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="foto_bukti_awal" class="form-label fw-semibold">Foto Bukti Awal</label>
                        <input
                            type="file"
                            class="form-control @error('foto_bukti_awal') is-invalid @enderror"
                            id="foto_bukti_awal"
                            name="foto_bukti_awal"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            required
                        >
                        <div class="form-text">Wajib diunggah. Format JPG, JPEG, atau PNG dengan ukuran maksimal 2 MB (BR-04).</div>
                        @error('foto_bukti_awal')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div id="preview-wrapper" class="mt-2 d-none">
                            <img id="preview-foto" src="#" alt="Pratinjau foto bukti awal" class="img-thumbnail" style="max-height: 220px;">
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" {{ $tiketHariIni >= $batasHarian ? 'disabled' : '' }}>
                            <i class="bi bi-send me-1"></i>Kirim Pengaduan
                        </button>
                        <a href="{{ route('warga.pengaduan.index') }}" class="btn btn-light">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const kecamatanSelect = document.getElementById('id_kecamatan');
    const kelurahanSelect = document.getElementById('id_kelurahan');
    const kategoriSelect = document.getElementById('id_kategori');
    const boxDuplikat = document.getElementById('box-duplikat');
    const pesanDuplikat = document.getElementById('pesan-duplikat');
    const daftarDuplikat = document.getElementById('daftar-duplikat');
    const konfirmasiCheckbox = document.getElementById('konfirmasi_duplikat');
    const fotoInput = document.getElementById('foto_bukti_awal');
    const previewWrapper = document.getElementById('preview-wrapper');
    const previewFoto = document.getElementById('preview-foto');

    const kelurahanUrlTemplate = @json(route('warga.kecamatan.kelurahan', ['kecamatan' => '__ID__']));
    const cekDuplikatUrl = @json(route('warga.pengaduan.cek-duplikat'));
    const oldKelurahan = @json((string) old('id_kelurahan', ''));

    async function loadKelurahan(kecamatanId, selectedId = '') {
        kelurahanSelect.innerHTML = '<option value="">Memuat kelurahan...</option>';
        kelurahanSelect.disabled = true;

        if (!kecamatanId) {
            kelurahanSelect.innerHTML = '<option value="">-- Pilih Kelurahan --</option>';
            kelurahanSelect.disabled = false;
            cekDuplikat();
            return;
        }

        try {
            const url = kelurahanUrlTemplate.replace('__ID__', encodeURIComponent(kecamatanId));
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const items = await res.json();

            kelurahanSelect.innerHTML = '<option value="">-- Pilih Kelurahan --</option>';
            items.forEach(function (item) {
                const option = document.createElement('option');
                option.value = item.id_kelurahan;
                option.textContent = item.nama_kelurahan;
                if (String(selectedId) === String(item.id_kelurahan)) {
                    option.selected = true;
                }
                kelurahanSelect.appendChild(option);
            });
        } catch (err) {
            kelurahanSelect.innerHTML = '<option value="">Gagal memuat kelurahan</option>';
        } finally {
            kelurahanSelect.disabled = false;
            cekDuplikat();
        }
    }

    async function cekDuplikat() {
        const kelId = kelurahanSelect.value;
        const katId = kategoriSelect.value;

        if (!kelId || !katId) {
            boxDuplikat.classList.add('d-none');
            daftarDuplikat.innerHTML = '';
            konfirmasiCheckbox.checked = false;
            return;
        }

        try {
            const url = `${cekDuplikatUrl}?id_kelurahan=${encodeURIComponent(kelId)}&id_kategori=${encodeURIComponent(katId)}`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (data.ada_duplikat && Array.isArray(data.tickets) && data.tickets.length > 0) {
                const nomorList = data.tickets.map(t => t.nomor_tiket).join(', ');
                pesanDuplikat.textContent = `Ditemukan pengaduan aktif pada kelurahan dan kategori yang sama dalam 7 hari terakhir: ${nomorList}.`;
                daftarDuplikat.innerHTML = '';
                data.tickets.forEach(function (t) {
                    const li = document.createElement('li');
                    li.textContent = `${t.nomor_tiket} - ${t.judul_pengaduan} (${t.status}, ${t.tanggal})`;
                    daftarDuplikat.appendChild(li);
                });
                boxDuplikat.classList.remove('d-none');
            } else {
                boxDuplikat.classList.add('d-none');
                daftarDuplikat.innerHTML = '';
                konfirmasiCheckbox.checked = false;
            }
        } catch (err) {
            // Biarkan validasi server menangani jika cek live gagal
        }
    }

    kecamatanSelect.addEventListener('change', function () {
        loadKelurahan(this.value);
    });
    kelurahanSelect.addEventListener('change', cekDuplikat);
    kategoriSelect.addEventListener('change', cekDuplikat);

    if (kecamatanSelect.value && kelurahanSelect.options.length <= 1) {
        loadKelurahan(kecamatanSelect.value, oldKelurahan);
    } else if (kelurahanSelect.value && kategoriSelect.value) {
        cekDuplikat();
    }

    fotoInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            previewWrapper.classList.add('d-none');
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            previewFoto.src = e.target.result;
            previewWrapper.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    });
});
</script>
@endpush

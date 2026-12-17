<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warga\KonfirmasiSelesaiRequest;
use App\Http\Requests\Warga\ReopenPengaduanRequest;
use App\Http\Requests\Warga\StorePengaduanRequest;
use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\TagMasalah;
use App\Models\User;
use App\Services\PengaduanService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaduanController extends Controller
{
    public function __construct(
        private readonly PengaduanService $pengaduanService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pengaduan::class);

        /** @var User $user */
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $pengaduans = Pengaduan::query()
            ->where('id_warga', $user->id_user)
            ->with(['kelurahan.kecamatan', 'kategori', 'tags'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nomor_tiket', 'like', "%{$search}%")
                        ->orWhere('judul_pengaduan', 'like', "%{$search}%")
                        ->orWhere('alamat_kejadian', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists($status, Pengaduan::STATUS_LABELS), function ($query) use ($status) {
                $query->where('status_terkini', $status);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_pengaduan')
            ->paginate(10)
            ->withQueryString();

        $tiketHariIni = $this->pengaduanService->hitungTiketHariIni($user);

        return view('warga.pengaduan.index', [
            'pengaduans' => $pengaduans,
            'search' => $search,
            'status' => $status,
            'statusLabels' => Pengaduan::STATUS_LABELS,
            'tiketHariIni' => $tiketHariIni,
            'batasHarian' => PengaduanService::BATAS_TIKET_HARIAN_WARGA,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Pengaduan::class);

        /** @var User $user */
        $user = $request->user();

        $kecamatans = Kecamatan::aktif()->orderBy('nama_kecamatan')->get();
        $kategoris = Kategori::aktif()->orderBy('nama_kategori')->get();
        $tags = TagMasalah::aktif()->orderBy('nama_tag')->get();

        $selectedKecamatan = (int) old('id_kecamatan', 0);
        $kelurahans = $selectedKecamatan > 0
            ? Kelurahan::aktif()
                ->where('id_kecamatan', $selectedKecamatan)
                ->orderBy('nama_kelurahan')
                ->get()
            : collect();

        $tiketHariIni = $this->pengaduanService->hitungTiketHariIni($user);

        return view('warga.pengaduan.create', [
            'kecamatans' => $kecamatans,
            'kelurahans' => $kelurahans,
            'kategoris' => $kategoris,
            'tags' => $tags,
            'tiketHariIni' => $tiketHariIni,
            'batasHarian' => PengaduanService::BATAS_TIKET_HARIAN_WARGA,
        ]);
    }

    public function store(StorePengaduanRequest $request): RedirectResponse
    {
        $this->authorize('create', Pengaduan::class);

        /** @var User $user */
        $user = $request->user();

        $pengaduan = $this->pengaduanService->buatPengaduan(
            warga: $user,
            data: $request->validated(),
            fotoAwal: $request->file('foto_bukti_awal'),
            konfirmasiDuplikat: $request->boolean('konfirmasi_duplikat')
        );

        return redirect()
            ->route('warga.pengaduan.show', $pengaduan)
            ->with('success', "Pengaduan berhasil dikirim dengan nomor tiket {$pengaduan->nomor_tiket}.");
    }

    public function show(Pengaduan $pengaduan): View
    {
        $this->authorize('view', $pengaduan);

        $pengaduan->load([
            'warga',
            'kelurahan.kecamatan',
            'kategori',
            'pekerja',
            'tags',
            'riwayatStatus.aktor',
        ]);

        $waktuKonfirmasiTerakhir = $this->pengaduanService->waktuKonfirmasiTerakhir($pengaduan);
        $batasKonfirmasi = $this->pengaduanService->batasWaktuKonfirmasi($pengaduan);
        $sudahLewatBatasKonfirmasi = $this->pengaduanService->apakahLewatBatasKonfirmasi($pengaduan);
        $sisaReopen = max(0, PengaduanService::BATAS_REOPEN - (int) $pengaduan->jumlah_reopen);
        $bisaReopen = $pengaduan->status_terkini === Pengaduan::STATUS_MENUNGGU_KONFIRMASI
            && $sisaReopen > 0
            && ! $sudahLewatBatasKonfirmasi;

        return view('warga.pengaduan.show', compact(
            'pengaduan',
            'waktuKonfirmasiTerakhir',
            'batasKonfirmasi',
            'sudahLewatBatasKonfirmasi',
            'sisaReopen',
            'bisaReopen'
        ));
    }

    public function konfirmasiSelesai(KonfirmasiSelesaiRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaWarga', $pengaduan);

        $validated = $request->validated();

        try {
            $updated = $this->pengaduanService->konfirmasiSelesai(
                pengaduan: $pengaduan,
                warga: $request->user(),
                rating: (int) $validated['rating_warga'],
                catatan: $validated['catatan_konfirmasi'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('warga.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('warga.pengaduan.show', $updated)
            ->with('success', "Terima kasih! Tiket {$updated->nomor_tiket} telah dikonfirmasi selesai dengan rating {$updated->rating_warga}/5.");
    }

    public function reopen(ReopenPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaWarga', $pengaduan);

        try {
            $updated = $this->pengaduanService->reopenPengaduan(
                pengaduan: $pengaduan,
                warga: $request->user(),
                alasan: (string) $request->validated('alasan_reopen')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('warga.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('warga.pengaduan.show', $updated)
            ->with('success', "Tiket {$updated->nomor_tiket} berhasil dibuka kembali (reopen ke-{$updated->jumlah_reopen} dari maksimal " . PengaduanService::BATAS_REOPEN . ").");
    }

    public function kelurahanByKecamatan(Kecamatan $kecamatan): JsonResponse
    {
        if (! $kecamatan->isAktif()) {
            return response()->json([]);
        }

        $kelurahans = $kecamatan->kelurahan()
            ->aktif()
            ->orderBy('nama_kelurahan')
            ->get(['id_kelurahan', 'nama_kelurahan', 'kode_kelurahan']);

        return response()->json($kelurahans);
    }

    public function cekDuplikat(Request $request): JsonResponse
    {
        $idKelurahan = (int) $request->query('id_kelurahan', 0);
        $idKategori = (int) $request->query('id_kategori', 0);

        if ($idKelurahan <= 0 || $idKategori <= 0) {
            return response()->json([
                'ada_duplikat' => false,
                'tickets' => [],
            ]);
        }

        $duplikat = $this->pengaduanService->cariDuplikatAktif7Hari($idKelurahan, $idKategori);

        return response()->json([
            'ada_duplikat' => $duplikat->isNotEmpty(),
            'tickets' => $duplikat->map(fn (Pengaduan $item) => [
                'nomor_tiket' => $item->nomor_tiket,
                'judul_pengaduan' => $item->judul_pengaduan,
                'status' => $item->statusLabel(),
                'tanggal' => $item->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ])->values(),
        ]);
    }
}

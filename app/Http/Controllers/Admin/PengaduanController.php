<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DisposisiPengaduanRequest;
use App\Http\Requests\Admin\KoreksiKelurahanRequest;
use App\Http\Requests\Admin\TolakPengaduanRequest;
use App\Models\Kategori;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\User;
use App\Services\PengaduanService;
use DomainException;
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

        $status = $request->has('status')
            ? (string) $request->query('status', 'semua')
            : Pengaduan::STATUS_MENUNGGU_VERIFIKASI;

        $search = trim((string) $request->query('q', ''));
        $kelurahanId = (string) $request->query('id_kelurahan', '');
        $kategoriId = (string) $request->query('id_kategori', '');

        $query = Pengaduan::query()
            ->with(['warga', 'kelurahan.kecamatan', 'kategori', 'pekerja', 'tags'])
            ->when($status !== 'semua' && array_key_exists($status, Pengaduan::STATUS_LABELS), function ($q) use ($status) {
                $q->where('status_terkini', $status);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nomor_tiket', 'like', "%{$search}%")
                        ->orWhere('judul_pengaduan', 'like', "%{$search}%")
                        ->orWhere('alamat_kejadian', 'like', "%{$search}%")
                        ->orWhereHas('warga', function ($w) use ($search) {
                            $w->where('nama_lengkap', 'like', "%{$search}%")
                                ->orWhere('nik', 'like', "%{$search}%");
                        });
                });
            })
            ->when($kelurahanId !== '', fn ($q) => $q->where('id_kelurahan', $kelurahanId))
            ->when($kategoriId !== '', fn ($q) => $q->where('id_kategori', $kategoriId));

        if ($status === Pengaduan::STATUS_MENUNGGU_VERIFIKASI) {
            $query->orderBy('created_at')->orderBy('id_pengaduan');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id_pengaduan');
        }

        $pengaduans = $query->paginate(10)->withQueryString();

        $rawCounts = Pengaduan::query()
            ->selectRaw('status_terkini, COUNT(*) as total')
            ->groupBy('status_terkini')
            ->pluck('total', 'status_terkini');

        $hitungStatus = [];
        foreach (array_keys(Pengaduan::STATUS_LABELS) as $key) {
            $hitungStatus[$key] = (int) ($rawCounts[$key] ?? 0);
        }
        $totalSemua = array_sum($hitungStatus);

        $kelurahans = Kelurahan::with('kecamatan')->orderBy('nama_kelurahan')->get();
        $kategoris = Kategori::orderBy('nama_kategori')->get();

        return view('admin.pengaduan.index', [
            'pengaduans' => $pengaduans,
            'status' => $status,
            'search' => $search,
            'kelurahanId' => $kelurahanId,
            'kategoriId' => $kategoriId,
            'statusLabels' => Pengaduan::STATUS_LABELS,
            'hitungStatus' => $hitungStatus,
            'totalSemua' => $totalSemua,
            'kelurahans' => $kelurahans,
            'kategoris' => $kategoris,
        ]);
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

        $kelurahans = Kelurahan::query()
            ->with('kecamatan')
            ->withCount([
                'pekerjaAktif',
                'pengaduan as beban_aktif_count' => fn ($q) => $q->whereIn('status_terkini', [
                    Pengaduan::STATUS_DIDISPOSISIKAN,
                    Pengaduan::STATUS_DIPROSES,
                ]),
            ])
            ->orderBy('nama_kelurahan')
            ->get();

        $pekerjasPerKelurahan = User::query()
            ->pekerja()
            ->aktif()
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'id_kelurahan', 'nama_lengkap'])
            ->groupBy('id_kelurahan')
            ->map(fn ($group) => $group->map(fn (User $u) => [
                'id_user' => $u->id_user,
                'nama_lengkap' => $u->nama_lengkap,
            ])->values());

        return view('admin.pengaduan.show', compact('pengaduan', 'kelurahans', 'pekerjasPerKelurahan'));
    }

    public function koreksiKelurahan(KoreksiKelurahanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaAdmin', $pengaduan);

        try {
            $updated = $this->pengaduanService->koreksiKelurahan(
                pengaduan: $pengaduan,
                admin: $request->user(),
                idKelurahanBaru: (int) $request->validated('id_kelurahan')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengaduan.show', $pengaduan)
            ->with('success', "Kelurahan tiket dikoreksi menjadi Kelurahan {$updated->kelurahan->nama_kelurahan}.");
    }

    public function disposisi(DisposisiPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaAdmin', $pengaduan);

        $validated = $request->validated();

        try {
            $updated = $this->pengaduanService->disposisikan(
                pengaduan: $pengaduan,
                admin: $request->user(),
                idKelurahanTujuan: (int) $validated['id_kelurahan'],
                idPekerja: isset($validated['id_pekerja']) ? (int) $validated['id_pekerja'] : null,
                catatan: $validated['catatan_disposisi'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengaduan.show', $pengaduan)
            ->with('success', "Tiket {$updated->nomor_tiket} berhasil didisposisikan ke Kelurahan {$updated->kelurahan->nama_kelurahan} (Petugas: {$updated->pekerja->nama_lengkap}).");
    }

    public function tolak(TolakPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaAdmin', $pengaduan);

        try {
            $updated = $this->pengaduanService->tolakPengaduan(
                pengaduan: $pengaduan,
                admin: $request->user(),
                alasan: (string) $request->validated('alasan_penolakan')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.pengaduan.show', $pengaduan)
            ->with('success', "Tiket {$updated->nomor_tiket} telah ditolak.");
    }
}

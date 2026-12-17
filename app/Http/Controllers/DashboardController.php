<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pengaduan;
use App\Models\TagMasalah;
use App\Models\User;
use App\Services\PengaduanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route($user->dashboardRouteName());
    }

    public function warga(Request $request, PengaduanService $pengaduanService): View
    {
        /** @var User $user */
        $user = $request->user();

        $baseQuery = Pengaduan::query()->where('id_warga', $user->id_user);

        $ringkasan = [
            'totalTiket' => (clone $baseQuery)->count(),
            'tiketAktif' => (clone $baseQuery)->whereNotIn('status_terkini', Pengaduan::STATUS_FINAL)->count(),
            'menungguKonfirmasi' => (clone $baseQuery)->where('status_terkini', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)->count(),
            'tiketSelesai' => (clone $baseQuery)->where('status_terkini', Pengaduan::STATUS_SELESAI)->count(),
            'tiketDitolak' => (clone $baseQuery)->where('status_terkini', Pengaduan::STATUS_DITOLAK)->count(),
            'tiketHariIni' => $pengaduanService->hitungTiketHariIni($user),
            'batasHarian' => PengaduanService::BATAS_TIKET_HARIAN_WARGA,
        ];

        $tiketMenungguKonfirmasi = (clone $baseQuery)
            ->where('status_terkini', Pengaduan::STATUS_MENUNGGU_KONFIRMASI)
            ->with(['kelurahan.kecamatan', 'kategori', 'pekerja'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (Pengaduan $tiket) use ($pengaduanService) {
                $tiket->setAttribute('batas_konfirmasi', $pengaduanService->batasWaktuKonfirmasi($tiket));
                $tiket->setAttribute('lewat_batas_konfirmasi', $pengaduanService->apakahLewatBatasKonfirmasi($tiket));

                return $tiket;
            });

        $tiketTerbaru = (clone $baseQuery)
            ->with(['kelurahan.kecamatan', 'kategori'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('warga.dashboard', [
            'user' => $user,
            'ringkasan' => $ringkasan,
            'tiketMenungguKonfirmasi' => $tiketMenungguKonfirmasi,
            'tiketTerbaru' => $tiketTerbaru,
        ]);
    }

    public function admin(Request $request): View
    {
        $summary = [
            'totalKecamatan' => Kecamatan::count(),
            'kecamatanAktif' => Kecamatan::aktif()->count(),
            'totalKelurahan' => Kelurahan::count(),
            'kelurahanAktif' => Kelurahan::aktif()->count(),
            'kelurahanTanpaPekerja' => Kelurahan::aktif()
                ->whereDoesntHave('pekerjaAktif')
                ->count(),
            'totalKategori' => Kategori::count(),
            'kategoriAktif' => Kategori::aktif()->count(),
            'totalTag' => TagMasalah::count(),
            'tagAktif' => TagMasalah::aktif()->count(),
            'totalPekerja' => User::pekerja()->count(),
            'pekerjaAktif' => User::pekerja()->aktif()->count(),
            'totalWarga' => User::where('role', User::ROLE_WARGA)->count(),
        ];

        $rawStatusCounts = Pengaduan::query()
            ->selectRaw('status_terkini, COUNT(*) as total')
            ->groupBy('status_terkini')
            ->pluck('total', 'status_terkini');

        $jumlahPerStatus = [];
        foreach (Pengaduan::STATUS_LABELS as $statusKey => $statusLabel) {
            $jumlahPerStatus[$statusKey] = [
                'label' => $statusLabel,
                'badge' => Pengaduan::badgeClassStatus($statusKey),
                'total' => (int) ($rawStatusCounts[$statusKey] ?? 0),
            ];
        }
        $totalPengaduan = array_sum(array_column($jumlahPerStatus, 'total'));

        $bebanKelurahan = Kelurahan::query()
            ->with('kecamatan')
            ->withCount([
                'pekerjaAktif',
                'pengaduan as didisposisikan_count' => fn ($q) => $q->where('status_terkini', Pengaduan::STATUS_DIDISPOSISIKAN),
                'pengaduan as diproses_count' => fn ($q) => $q->where('status_terkini', Pengaduan::STATUS_DIPROSES),
                'pengaduan as beban_aktif_count' => fn ($q) => $q->whereIn('status_terkini', [
                    Pengaduan::STATUS_DIDISPOSISIKAN,
                    Pengaduan::STATUS_DIPROSES,
                ]),
                'pengaduan as total_tiket_count',
            ])
            ->orderBy('nama_kelurahan')
            ->get();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'summary' => $summary,
            'jumlahPerStatus' => $jumlahPerStatus,
            'totalPengaduan' => $totalPengaduan,
            'bebanKelurahan' => $bebanKelurahan,
        ]);
    }

    public function pekerja(Request $request): View
    {
        /** @var User $user */
        $user = $request->user()->load('kelurahan.kecamatan');

        $statusWilayah = [
            Pengaduan::STATUS_DIDISPOSISIKAN,
            Pengaduan::STATUS_DIPROSES,
            Pengaduan::STATUS_MENUNGGU_KONFIRMASI,
            Pengaduan::STATUS_SELESAI,
        ];

        $filterStatus = $request->has('status')
            ? (string) $request->query('status', 'aktif')
            : 'aktif';
        $search = trim((string) $request->query('q', ''));

        $hitungStatus = array_fill_keys($statusWilayah, 0);

        if ($user->id_kelurahan !== null) {
            $rawCounts = Pengaduan::query()
                ->where('id_kelurahan', $user->id_kelurahan)
                ->whereIn('status_terkini', $statusWilayah)
                ->selectRaw('status_terkini, COUNT(*) as total')
                ->groupBy('status_terkini')
                ->pluck('total', 'status_terkini');

            foreach ($statusWilayah as $key) {
                $hitungStatus[$key] = (int) ($rawCounts[$key] ?? 0);
            }

            $pengaduans = Pengaduan::query()
                ->where('id_kelurahan', $user->id_kelurahan)
                ->whereIn('status_terkini', $statusWilayah)
                ->with(['warga', 'kategori', 'pekerja', 'tags'])
                ->when($filterStatus === 'aktif', function ($q) {
                    $q->whereIn('status_terkini', [
                        Pengaduan::STATUS_DIDISPOSISIKAN,
                        Pengaduan::STATUS_DIPROSES,
                    ]);
                })
                ->when(in_array($filterStatus, $statusWilayah, true), function ($q) use ($filterStatus) {
                    $q->where('status_terkini', $filterStatus);
                })
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('nomor_tiket', 'like', "%{$search}%")
                            ->orWhere('judul_pengaduan', 'like', "%{$search}%")
                            ->orWhere('alamat_kejadian', 'like', "%{$search}%");
                    });
                })
                ->orderByRaw("CASE WHEN status_terkini = 'didisposisikan' THEN 0 WHEN status_terkini = 'diproses' THEN 1 ELSE 2 END")
                ->orderByDesc('updated_at')
                ->paginate(10)
                ->withQueryString();
        } else {
            $pengaduans = Pengaduan::query()
                ->whereRaw('1 = 0')
                ->paginate(10);
        }

        return view('pekerja.dashboard', [
            'user' => $user,
            'pengaduans' => $pengaduans,
            'filterStatus' => $filterStatus,
            'search' => $search,
            'hitungStatus' => $hitungStatus,
        ]);
    }
}

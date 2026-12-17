<?php

namespace App\Http\Controllers\Pekerja;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pekerja\ReturPengaduanRequest;
use App\Http\Requests\Pekerja\SelesaikanPengaduanRequest;
use App\Models\Pengaduan;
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

        return view('pekerja.pengaduan.show', compact('pengaduan'));
    }

    public function mulaiProses(Request $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaPekerja', $pengaduan);

        try {
            $updated = $this->pengaduanService->mulaiProses(
                pengaduan: $pengaduan,
                pekerja: $request->user(),
                catatan: $request->input('catatan_mulai')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('pekerja.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pekerja.pengaduan.show', $updated)
            ->with('success', "Tiket {$updated->nomor_tiket} sekarang berstatus Diproses atas nama Anda.");
    }

    public function retur(ReturPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaPekerja', $pengaduan);

        try {
            $updated = $this->pengaduanService->returKeAdmin(
                pengaduan: $pengaduan,
                pekerja: $request->user(),
                catatanRetur: (string) $request->validated('catatan_retur')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('pekerja.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pekerja.dashboard')
            ->with('success', "Tiket {$updated->nomor_tiket} berhasil diretur ke Admin Kota.");
    }

    public function selesaikan(SelesaikanPengaduanRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $this->authorize('kelolaPekerja', $pengaduan);

        try {
            $updated = $this->pengaduanService->selesaikanPekerjaan(
                pengaduan: $pengaduan,
                pekerja: $request->user(),
                catatanPenyelesaian: (string) $request->validated('catatan_penyelesaian'),
                fotoBukti: $request->file('foto_bukti_tindakan')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('pekerja.pengaduan.show', $pengaduan)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pekerja.pengaduan.show', $updated)
            ->with('success', "Tiket {$updated->nomor_tiket} telah ditandai selesai dikerjakan dan menunggu konfirmasi warga.");
    }
}

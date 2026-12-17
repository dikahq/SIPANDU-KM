<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KelurahanRequest;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KelurahanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kecamatanId = $request->query('id_kecamatan', '');
        $status = (string) $request->query('status_aktif', '');

        $kelurahans = Kelurahan::query()
            ->with('kecamatan')
            ->withCount(['pekerjaAktif', 'pengaduan'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_kelurahan', 'like', "%{$search}%")
                        ->orWhere('nama_kelurahan', 'like', "%{$search}%")
                        ->orWhereHas('kecamatan', fn ($kec) => $kec->where('nama_kecamatan', 'like', "%{$search}%"));
                });
            })
            ->when($kecamatanId !== '', fn ($query) => $query->where('id_kecamatan', $kecamatanId))
            ->when(in_array($status, [Kelurahan::STATUS_AKTIF, Kelurahan::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status_aktif', $status);
            })
            ->orderBy('nama_kelurahan')
            ->paginate(10)
            ->withQueryString();

        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('admin.kelurahan.index', compact('kelurahans', 'kecamatans', 'search', 'kecamatanId', 'status'));
    }

    public function create(): View
    {
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('admin.kelurahan.form', [
            'kelurahan' => new Kelurahan([
                'kuota_tiket_aktif' => 15,
                'status_aktif' => Kelurahan::STATUS_AKTIF,
            ]),
            'kecamatans' => $kecamatans,
            'isEdit' => false,
        ]);
    }

    public function store(KelurahanRequest $request): RedirectResponse
    {
        Kelurahan::create($request->validated());

        return redirect()
            ->route('admin.kelurahan.index')
            ->with('success', 'Data kelurahan berhasil ditambahkan.');
    }

    public function edit(Kelurahan $kelurahan): View
    {
        $kecamatans = Kecamatan::orderBy('nama_kecamatan')->get();

        return view('admin.kelurahan.form', [
            'kelurahan' => $kelurahan,
            'kecamatans' => $kecamatans,
            'isEdit' => true,
        ]);
    }

    public function update(KelurahanRequest $request, Kelurahan $kelurahan): RedirectResponse
    {
        $kelurahan->update($request->validated());

        return redirect()
            ->route('admin.kelurahan.index')
            ->with('success', 'Data kelurahan berhasil diperbarui.');
    }

    public function toggleStatus(Kelurahan $kelurahan): RedirectResponse
    {
        $statusBaru = $kelurahan->isAktif()
            ? Kelurahan::STATUS_NONAKTIF
            : Kelurahan::STATUS_AKTIF;

        $kelurahan->update(['status_aktif' => $statusBaru]);

        return redirect()
            ->route('admin.kelurahan.index')
            ->with('success', "Status kelurahan {$kelurahan->nama_kelurahan} diubah menjadi {$statusBaru}.");
    }

    public function destroy(Kelurahan $kelurahan): RedirectResponse
    {
        if ($kelurahan->users()->exists() || $kelurahan->pengaduan()->exists()) {
            return redirect()
                ->route('admin.kelurahan.index')
                ->with('error', 'Kelurahan tidak dapat dihapus permanen karena sudah digunakan oleh pekerja atau pengaduan. Gunakan tombol Nonaktifkan.');
        }

        $kelurahan->delete();

        return redirect()
            ->route('admin.kelurahan.index')
            ->with('success', 'Data kelurahan berhasil dihapus.');
    }
}

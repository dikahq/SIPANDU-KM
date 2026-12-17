<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KecamatanRequest;
use App\Models\Kecamatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KecamatanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status_aktif', '');

        $kecamatans = Kecamatan::query()
            ->withCount('kelurahan')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_kecamatan', 'like', "%{$search}%")
                        ->orWhere('nama_kecamatan', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [Kecamatan::STATUS_AKTIF, Kecamatan::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status_aktif', $status);
            })
            ->orderBy('nama_kecamatan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kecamatan.index', compact('kecamatans', 'search', 'status'));
    }

    public function create(): View
    {
        return view('admin.kecamatan.form', [
            'kecamatan' => new Kecamatan(['status_aktif' => Kecamatan::STATUS_AKTIF]),
            'isEdit' => false,
        ]);
    }

    public function store(KecamatanRequest $request): RedirectResponse
    {
        Kecamatan::create($request->validated());

        return redirect()
            ->route('admin.kecamatan.index')
            ->with('success', 'Data kecamatan berhasil ditambahkan.');
    }

    public function edit(Kecamatan $kecamatan): View
    {
        return view('admin.kecamatan.form', [
            'kecamatan' => $kecamatan,
            'isEdit' => true,
        ]);
    }

    public function update(KecamatanRequest $request, Kecamatan $kecamatan): RedirectResponse
    {
        $kecamatan->update($request->validated());

        return redirect()
            ->route('admin.kecamatan.index')
            ->with('success', 'Data kecamatan berhasil diperbarui.');
    }

    public function toggleStatus(Kecamatan $kecamatan): RedirectResponse
    {
        $statusBaru = $kecamatan->isAktif()
            ? Kecamatan::STATUS_NONAKTIF
            : Kecamatan::STATUS_AKTIF;

        $kecamatan->update(['status_aktif' => $statusBaru]);

        return redirect()
            ->route('admin.kecamatan.index')
            ->with('success', "Status kecamatan {$kecamatan->nama_kecamatan} diubah menjadi {$statusBaru}.");
    }

    public function destroy(Kecamatan $kecamatan): RedirectResponse
    {
        if ($kecamatan->kelurahan()->exists()) {
            return redirect()
                ->route('admin.kecamatan.index')
                ->with('error', 'Kecamatan tidak dapat dihapus permanen karena sudah memiliki data kelurahan. Gunakan tombol Nonaktifkan.');
        }

        $kecamatan->delete();

        return redirect()
            ->route('admin.kecamatan.index')
            ->with('success', 'Data kecamatan berhasil dihapus.');
    }
}

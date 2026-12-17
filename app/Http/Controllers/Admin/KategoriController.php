<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status_aktif', '');

        $kategoris = Kategori::query()
            ->withCount('pengaduan')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_kategori', 'like', "%{$search}%")
                        ->orWhere('deskripsi_kategori', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [Kategori::STATUS_AKTIF, Kategori::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status_aktif', $status);
            })
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', compact('kategoris', 'search', 'status'));
    }

    public function create(): View
    {
        return view('admin.kategori.form', [
            'kategori' => new Kategori([
                'estimasi_sla_hari' => 3,
                'status_aktif' => Kategori::STATUS_AKTIF,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        Kategori::create($request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Data kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.kategori.form', [
            'kategori' => $kategori,
            'isEdit' => true,
        ]);
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Data kategori berhasil diperbarui.');
    }

    public function toggleStatus(Kategori $kategori): RedirectResponse
    {
        $statusBaru = $kategori->isAktif()
            ? Kategori::STATUS_NONAKTIF
            : Kategori::STATUS_AKTIF;

        $kategori->update(['status_aktif' => $statusBaru]);

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', "Status kategori {$kategori->nama_kategori} diubah menjadi {$statusBaru}.");
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->pengaduan()->exists()) {
            return redirect()
                ->route('admin.kategori.index')
                ->with('error', 'Kategori tidak dapat dihapus permanen karena sudah digunakan pada pengaduan. Gunakan tombol Nonaktifkan.');
        }

        $kategori->delete();

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Data kategori berhasil dihapus.');
    }
}

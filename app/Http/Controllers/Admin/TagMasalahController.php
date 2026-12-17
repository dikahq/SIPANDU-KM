<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagMasalahRequest;
use App\Models\TagMasalah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagMasalahController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $urgensi = (string) $request->query('tingkat_urgensi', '');
        $status = (string) $request->query('status_aktif', '');

        $tags = TagMasalah::query()
            ->withCount('pengaduan')
            ->when($search !== '', fn ($query) => $query->where('nama_tag', 'like', "%{$search}%"))
            ->when(in_array($urgensi, [TagMasalah::URGENSI_RENDAH, TagMasalah::URGENSI_SEDANG, TagMasalah::URGENSI_TINGGI], true), function ($query) use ($urgensi) {
                $query->where('tingkat_urgensi', $urgensi);
            })
            ->when(in_array($status, [TagMasalah::STATUS_AKTIF, TagMasalah::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status_aktif', $status);
            })
            ->orderBy('nama_tag')
            ->paginate(10)
            ->withQueryString();

        return view('admin.tag.index', compact('tags', 'search', 'urgensi', 'status'));
    }

    public function create(): View
    {
        return view('admin.tag.form', [
            'tag' => new TagMasalah([
                'tingkat_urgensi' => TagMasalah::URGENSI_SEDANG,
                'status_aktif' => TagMasalah::STATUS_AKTIF,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(TagMasalahRequest $request): RedirectResponse
    {
        TagMasalah::create($request->validated());

        return redirect()
            ->route('admin.tag.index')
            ->with('success', 'Data tag masalah berhasil ditambahkan.');
    }

    public function edit(TagMasalah $tag): View
    {
        return view('admin.tag.form', [
            'tag' => $tag,
            'isEdit' => true,
        ]);
    }

    public function update(TagMasalahRequest $request, TagMasalah $tag): RedirectResponse
    {
        $tag->update($request->validated());

        return redirect()
            ->route('admin.tag.index')
            ->with('success', 'Data tag masalah berhasil diperbarui.');
    }

    public function toggleStatus(TagMasalah $tag): RedirectResponse
    {
        $statusBaru = $tag->isAktif()
            ? TagMasalah::STATUS_NONAKTIF
            : TagMasalah::STATUS_AKTIF;

        $tag->update(['status_aktif' => $statusBaru]);

        return redirect()
            ->route('admin.tag.index')
            ->with('success', "Status tag {$tag->nama_tag} diubah menjadi {$statusBaru}.");
    }

    public function destroy(TagMasalah $tag): RedirectResponse
    {
        if ($tag->pengaduan()->exists()) {
            return redirect()
                ->route('admin.tag.index')
                ->with('error', 'Tag masalah tidak dapat dihapus permanen karena sudah digunakan pada pengaduan. Gunakan tombol Nonaktifkan.');
        }

        $tag->delete();

        return redirect()
            ->route('admin.tag.index')
            ->with('success', 'Data tag masalah berhasil dihapus.');
    }
}

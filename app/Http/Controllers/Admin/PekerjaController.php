<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PekerjaRequest;
use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PekerjaController extends Controller
{
    private function ensurePekerja(User $pekerja): void
    {
        abort_unless($pekerja->isPekerja(), 404);
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kelurahanId = $request->query('id_kelurahan', '');
        $status = (string) $request->query('status_akun', '');

        $pekerjas = User::query()
            ->pekerja()
            ->with('kelurahan.kecamatan')
            ->withCount('pengaduanDitangani')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('no_telepon', 'like', "%{$search}%");
                });
            })
            ->when($kelurahanId !== '', fn ($query) => $query->where('id_kelurahan', $kelurahanId))
            ->when(in_array($status, [User::STATUS_AKTIF, User::STATUS_NONAKTIF], true), function ($query) use ($status) {
                $query->where('status_akun', $status);
            })
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        $kelurahans = Kelurahan::with('kecamatan')->orderBy('nama_kelurahan')->get();

        return view('admin.pekerja.index', compact('pekerjas', 'kelurahans', 'search', 'kelurahanId', 'status'));
    }

    public function create(): View
    {
        $kelurahans = Kelurahan::with('kecamatan')->orderBy('nama_kelurahan')->get();

        return view('admin.pekerja.form', [
            'pekerja' => new User([
                'role' => User::ROLE_PEKERJA,
                'status_akun' => User::STATUS_AKTIF,
            ]),
            'kelurahans' => $kelurahans,
            'isEdit' => false,
        ]);
    }

    public function store(PekerjaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['role'] = User::ROLE_PEKERJA;

        User::create($data);

        return redirect()
            ->route('admin.pekerja.index')
            ->with('success', 'Akun pekerja wilayah berhasil ditambahkan.');
    }

    public function edit(User $pekerja): View
    {
        $this->ensurePekerja($pekerja);
        $kelurahans = Kelurahan::with('kecamatan')->orderBy('nama_kelurahan')->get();

        return view('admin.pekerja.form', [
            'pekerja' => $pekerja,
            'kelurahans' => $kelurahans,
            'isEdit' => true,
        ]);
    }

    public function update(PekerjaRequest $request, User $pekerja): RedirectResponse
    {
        $this->ensurePekerja($pekerja);

        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['role'] = User::ROLE_PEKERJA;

        $pekerja->update($data);

        return redirect()
            ->route('admin.pekerja.index')
            ->with('success', 'Akun pekerja wilayah berhasil diperbarui.');
    }

    public function toggleStatus(User $pekerja): RedirectResponse
    {
        $this->ensurePekerja($pekerja);

        $statusBaru = $pekerja->isAktif()
            ? User::STATUS_NONAKTIF
            : User::STATUS_AKTIF;

        $pekerja->update(['status_akun' => $statusBaru]);

        return redirect()
            ->route('admin.pekerja.index')
            ->with('success', "Status akun pekerja {$pekerja->nama_lengkap} diubah menjadi {$statusBaru}.");
    }

    public function destroy(User $pekerja): RedirectResponse
    {
        $this->ensurePekerja($pekerja);

        if ($pekerja->pengaduanDitangani()->exists() || $pekerja->riwayatStatus()->exists()) {
            return redirect()
                ->route('admin.pekerja.index')
                ->with('error', 'Akun pekerja tidak dapat dihapus permanen karena sudah memiliki riwayat penanganan pengaduan. Gunakan tombol Nonaktifkan.');
        }

        $pekerja->delete();

        return redirect()
            ->route('admin.pekerja.index')
            ->with('success', 'Akun pekerja wilayah berhasil dihapus.');
    }
}

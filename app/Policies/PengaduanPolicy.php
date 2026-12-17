<?php

namespace App\Policies;

use App\Models\Pengaduan;
use App\Models\User;

class PengaduanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAktif()
            && ($user->isWarga() || $user->isAdmin() || $user->isPekerja());
    }

    public function create(User $user): bool
    {
        return $user->isAktif() && $user->isWarga();
    }

    public function view(User $user, Pengaduan $pengaduan): bool
    {
        if (! $user->isAktif()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWarga()) {
            return (int) $pengaduan->id_warga === (int) $user->id_user;
        }

        if ($user->isPekerja()) {
            return $user->id_kelurahan !== null
                && (int) $pengaduan->id_kelurahan === (int) $user->id_kelurahan
                && ! in_array($pengaduan->status_terkini, [
                    Pengaduan::STATUS_MENUNGGU_VERIFIKASI,
                    Pengaduan::STATUS_DITOLAK,
                ], true);
        }

        return false;
    }

    public function kelolaAdmin(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isAktif() && $user->isAdmin();
    }

    public function kelolaPekerja(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isAktif()
            && $user->isPekerja()
            && $user->id_kelurahan !== null
            && (int) $pengaduan->id_kelurahan === (int) $user->id_kelurahan;
    }

    public function kelolaWarga(User $user, Pengaduan $pengaduan): bool
    {
        return $user->isAktif()
            && $user->isWarga()
            && (int) $pengaduan->id_warga === (int) $user->id_user;
    }
}

<?php

namespace Database\Seeders;

use App\Models\Kelurahan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed 1 admin kota, pekerja untuk tiap kelurahan KECUALI Karang Asih (tes BR-06), dan 2 warga.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        // 1 Admin Kota
        User::updateOrCreate(
            ['email' => 'admin@sipandu.test'],
            [
                'id_kelurahan' => null,
                'nik' => '3271010101850001',
                'nama_lengkap' => 'Admin Kota Nusantara',
                'password' => $password,
                'no_telepon' => '081100000001',
                'alamat_lengkap' => 'Jl. Balai Kota No. 1, Kota Nusantara Jaya',
                'role' => User::ROLE_ADMIN,
                'status_akun' => User::STATUS_AKTIF,
            ]
        );

        // Pekerja untuk tiap kelurahan KECUALI KEL-MS02 (Karang Asih) untuk pengujian BR-06
        $pekerjaList = [
            [
                'kode_kelurahan' => 'KEL-BI01',
                'email' => 'pekerja.tanjungsari@sipandu.test',
                'nik' => '3271020101900001',
                'nama_lengkap' => 'Rudi Hartono (Tanjung Sari)',
                'no_telepon' => '081200000101',
                'alamat_lengkap' => 'Jl. Tanjung Sari Raya No. 10, Kec. Bumi Indah',
            ],
            [
                'kode_kelurahan' => 'KEL-BI02',
                'email' => 'pekerja.mekarjaya@sipandu.test',
                'nik' => '3271020201900002',
                'nama_lengkap' => 'Andi Wijaya (Mekar Jaya)',
                'no_telepon' => '081200000102',
                'alamat_lengkap' => 'Jl. Mekar Jaya No. 14, Kec. Bumi Indah',
            ],
            [
                'kode_kelurahan' => 'KEL-TK01',
                'email' => 'pekerja.tirtasari@sipandu.test',
                'nik' => '3271030101910003',
                'nama_lengkap' => 'Dewi Lestari (Tirta Sari)',
                'no_telepon' => '081200000201',
                'alamat_lengkap' => 'Jl. Tirta Sari Barat No. 5, Kec. Tirta Kencana',
            ],
            [
                'kode_kelurahan' => 'KEL-TK02',
                'email' => 'pekerja.sumberagung@sipandu.test',
                'nik' => '3271030201910004',
                'nama_lengkap' => 'Hendra Gunawan (Sumber Agung)',
                'no_telepon' => '081200000202',
                'alamat_lengkap' => 'Jl. Sumber Agung No. 22, Kec. Tirta Kencana',
            ],
            [
                'kode_kelurahan' => 'KEL-MS01',
                'email' => 'pekerja.mandalamukti@sipandu.test',
                'nik' => '3271040101920005',
                'nama_lengkap' => 'Agus Setiawan (Mandala Mukti)',
                'no_telepon' => '081200000301',
                'alamat_lengkap' => 'Jl. Mandala Mukti No. 8, Kec. Mandala Sari',
            ],
        ];

        $kelurahanMap = Kelurahan::query()
            ->pluck('id_kelurahan', 'kode_kelurahan');

        foreach ($pekerjaList as $pekerja) {
            $kelurahanId = $kelurahanMap[$pekerja['kode_kelurahan']] ?? null;

            User::updateOrCreate(
                ['email' => $pekerja['email']],
                [
                    'id_kelurahan' => $kelurahanId,
                    'nik' => $pekerja['nik'],
                    'nama_lengkap' => $pekerja['nama_lengkap'],
                    'password' => $password,
                    'no_telepon' => $pekerja['no_telepon'],
                    'alamat_lengkap' => $pekerja['alamat_lengkap'],
                    'role' => User::ROLE_PEKERJA,
                    'status_akun' => User::STATUS_AKTIF,
                ]
            );
        }

        // 2 Warga
        $wargaList = [
            [
                'email' => 'warga1@sipandu.test',
                'nik' => '3271011505950001',
                'nama_lengkap' => 'Budi Santoso',
                'no_telepon' => '081300000001',
                'alamat_lengkap' => 'Jl. Kenanga No. 12, Tanjung Sari, Bumi Indah',
            ],
            [
                'email' => 'warga2@sipandu.test',
                'nik' => '3271012208970002',
                'nama_lengkap' => 'Siti Rahmawati',
                'no_telepon' => '081300000002',
                'alamat_lengkap' => 'Jl. Melati Blok C No. 4, Tirta Sari, Tirta Kencana',
            ],
        ];

        foreach ($wargaList as $warga) {
            User::updateOrCreate(
                ['email' => $warga['email']],
                [
                    'id_kelurahan' => null,
                    'nik' => $warga['nik'],
                    'nama_lengkap' => $warga['nama_lengkap'],
                    'password' => $password,
                    'no_telepon' => $warga['no_telepon'],
                    'alamat_lengkap' => $warga['alamat_lengkap'],
                    'role' => User::ROLE_WARGA,
                    'status_akun' => User::STATUS_AKTIF,
                ]
            );
        }
    }
}

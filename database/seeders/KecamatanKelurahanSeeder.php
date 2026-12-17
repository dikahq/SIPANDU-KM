<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Database\Seeder;

class KecamatanKelurahanSeeder extends Seeder
{
    /**
     * Seed 3 kecamatan dan 2 kelurahan per kecamatan (termasuk Tanjung Sari di Bumi Indah).
     */
    public function run(): void
    {
        $wilayah = [
            [
                'kode_kecamatan' => 'KEC-BI',
                'nama_kecamatan' => 'Bumi Indah',
                'kelurahan' => [
                    ['kode_kelurahan' => 'KEL-BI01', 'nama_kelurahan' => 'Tanjung Sari', 'kuota_tiket_aktif' => 15],
                    ['kode_kelurahan' => 'KEL-BI02', 'nama_kelurahan' => 'Mekar Jaya', 'kuota_tiket_aktif' => 15],
                ],
            ],
            [
                'kode_kecamatan' => 'KEC-TK',
                'nama_kecamatan' => 'Tirta Kencana',
                'kelurahan' => [
                    ['kode_kelurahan' => 'KEL-TK01', 'nama_kelurahan' => 'Tirta Sari', 'kuota_tiket_aktif' => 15],
                    ['kode_kelurahan' => 'KEL-TK02', 'nama_kelurahan' => 'Sumber Agung', 'kuota_tiket_aktif' => 15],
                ],
            ],
            [
                'kode_kecamatan' => 'KEC-MS',
                'nama_kecamatan' => 'Mandala Sari',
                'kelurahan' => [
                    ['kode_kelurahan' => 'KEL-MS01', 'nama_kelurahan' => 'Mandala Mukti', 'kuota_tiket_aktif' => 15],
                    ['kode_kelurahan' => 'KEL-MS02', 'nama_kelurahan' => 'Karang Asih', 'kuota_tiket_aktif' => 15],
                ],
            ],
        ];

        foreach ($wilayah as $item) {
            $kecamatan = Kecamatan::updateOrCreate(
                ['kode_kecamatan' => $item['kode_kecamatan']],
                [
                    'nama_kecamatan' => $item['nama_kecamatan'],
                    'status_aktif' => Kecamatan::STATUS_AKTIF,
                ]
            );

            foreach ($item['kelurahan'] as $kel) {
                Kelurahan::updateOrCreate(
                    ['kode_kelurahan' => $kel['kode_kelurahan']],
                    [
                        'id_kecamatan' => $kecamatan->id_kecamatan,
                        'nama_kelurahan' => $kel['nama_kelurahan'],
                        'kuota_tiket_aktif' => $kel['kuota_tiket_aktif'],
                        'status_aktif' => Kelurahan::STATUS_AKTIF,
                    ]
                );
            }
        }
    }
}

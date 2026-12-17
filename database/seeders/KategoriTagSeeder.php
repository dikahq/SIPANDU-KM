<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\TagMasalah;
use Illuminate\Database\Seeder;

class KategoriTagSeeder extends Seeder
{
    /**
     * Seed data master kategori dan tag masalah.
     */
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'Jalan & Trotoar',
                'deskripsi_kategori' => 'Jalan berlubang, trotoar rusak, dan marka jalan pudar.',
                'estimasi_sla_hari' => 5,
            ],
            [
                'nama_kategori' => 'Drainase & Banjir',
                'deskripsi_kategori' => 'Saluran air tersumbat, selokan meluap, dan genangan.',
                'estimasi_sla_hari' => 3,
            ],
            [
                'nama_kategori' => 'Kebersihan & Sampah',
                'deskripsi_kategori' => 'Penumpukan sampah liar dan keterlambatan pengangkutan.',
                'estimasi_sla_hari' => 2,
            ],
            [
                'nama_kategori' => 'Penerangan Jalan',
                'deskripsi_kategori' => 'Lampu penerangan jalan umum mati atau berkedip.',
                'estimasi_sla_hari' => 3,
            ],
            [
                'nama_kategori' => 'Fasilitas Umum',
                'deskripsi_kategori' => 'Kerusakan taman kota, halte, dan fasilitas publik lainnya.',
                'estimasi_sla_hari' => 7,
            ],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::updateOrCreate(
                ['nama_kategori' => $kategori['nama_kategori']],
                [
                    'deskripsi_kategori' => $kategori['deskripsi_kategori'],
                    'estimasi_sla_hari' => $kategori['estimasi_sla_hari'],
                    'status_aktif' => Kategori::STATUS_AKTIF,
                ]
            );
        }

        $tags = [
            ['nama_tag' => 'Membahayakan Pengendara', 'tingkat_urgensi' => TagMasalah::URGENSI_TINGGI],
            ['nama_tag' => 'Genangan Air', 'tingkat_urgensi' => TagMasalah::URGENSI_TINGGI],
            ['nama_tag' => 'Gelap Total', 'tingkat_urgensi' => TagMasalah::URGENSI_TINGGI],
            ['nama_tag' => 'Bau Menyengat', 'tingkat_urgensi' => TagMasalah::URGENSI_SEDANG],
            ['nama_tag' => 'Akses Terhambat', 'tingkat_urgensi' => TagMasalah::URGENSI_SEDANG],
            ['nama_tag' => 'Perawatan Ringan', 'tingkat_urgensi' => TagMasalah::URGENSI_RENDAH],
        ];

        foreach ($tags as $tag) {
            TagMasalah::updateOrCreate(
                ['nama_tag' => $tag['nama_tag']],
                [
                    'tingkat_urgensi' => $tag['tingkat_urgensi'],
                    'status_aktif' => TagMasalah::STATUS_AKTIF,
                ]
            );
        }
    }
}

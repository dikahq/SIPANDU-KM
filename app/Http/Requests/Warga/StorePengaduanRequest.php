<?php

namespace App\Http\Requests\Warga;

use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\TagMasalah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isWarga() && $user->isAktif();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul_pengaduan' => trim((string) $this->input('judul_pengaduan')),
            'alamat_kejadian' => trim((string) $this->input('alamat_kejadian')),
            'deskripsi_aduan' => trim((string) $this->input('deskripsi_aduan')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_kecamatan' => [
                'required',
                'integer',
                Rule::exists('kecamatan', 'id_kecamatan')->where('status_aktif', Kecamatan::STATUS_AKTIF),
            ],
            'id_kelurahan' => [
                'required',
                'integer',
                Rule::exists('kelurahan', 'id_kelurahan')
                    ->where('status_aktif', Kelurahan::STATUS_AKTIF)
                    ->where('id_kecamatan', $this->input('id_kecamatan')),
            ],
            'id_kategori' => [
                'required',
                'integer',
                Rule::exists('kategori', 'id_kategori')->where('status_aktif', Kategori::STATUS_AKTIF),
            ],
            'tags' => ['required', 'array', 'min:1'],
            'tags.*' => [
                'integer',
                Rule::exists('tag_masalah', 'id_tag')->where('status_aktif', TagMasalah::STATUS_AKTIF),
            ],
            'judul_pengaduan' => ['required', 'string', 'max:120'],
            'alamat_kejadian' => ['required', 'string', 'max:150'],
            'deskripsi_aduan' => ['required', 'string', 'min:10'],
            'foto_bukti_awal' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'konfirmasi_duplikat' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_kecamatan.required' => 'Kecamatan wajib dipilih.',
            'id_kecamatan.exists' => 'Kecamatan tidak valid atau sedang nonaktif.',
            'id_kelurahan.required' => 'Kelurahan wajib dipilih.',
            'id_kelurahan.exists' => 'Kelurahan tidak valid, nonaktif, atau tidak sesuai dengan kecamatan terpilih.',
            'id_kategori.required' => 'Kategori pengaduan wajib dipilih.',
            'id_kategori.exists' => 'Kategori tidak valid atau sedang nonaktif.',
            'tags.required' => 'Pilih minimal 1 tag masalah.',
            'tags.array' => 'Format pilihan tag tidak valid.',
            'tags.min' => 'Pilih minimal 1 tag masalah.',
            'tags.*.exists' => 'Salah satu tag masalah yang dipilih tidak valid atau nonaktif.',
            'judul_pengaduan.required' => 'Judul pengaduan wajib diisi.',
            'judul_pengaduan.max' => 'Judul pengaduan maksimal 120 karakter.',
            'alamat_kejadian.required' => 'Alamat kejadian wajib diisi.',
            'alamat_kejadian.max' => 'Alamat kejadian maksimal 150 karakter.',
            'deskripsi_aduan.required' => 'Kronologi pengaduan wajib diisi.',
            'deskripsi_aduan.min' => 'Kronologi pengaduan minimal 10 karakter.',
            'foto_bukti_awal.required' => 'Foto bukti awal wajib diunggah (BR-04).',
            'foto_bukti_awal.file' => 'Foto bukti awal harus berupa file.',
            'foto_bukti_awal.image' => 'Foto bukti awal harus berupa gambar.',
            'foto_bukti_awal.mimes' => 'Format foto bukti awal harus JPG, JPEG, atau PNG (BR-04).',
            'foto_bukti_awal.max' => 'Ukuran foto bukti awal maksimal 2 MB (BR-04).',
        ];
    }
}

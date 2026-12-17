<?php

namespace App\Http\Requests\Admin;

use App\Models\Kategori;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KategoriRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_kategori' => trim((string) $this->input('nama_kategori')),
            'deskripsi_kategori' => trim((string) $this->input('deskripsi_kategori')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Kategori|null $kategori */
        $kategori = $this->route('kategori');

        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kategori', 'nama_kategori')->ignore($kategori?->id_kategori, 'id_kategori'),
            ],
            'deskripsi_kategori' => ['required', 'string', 'max:150'],
            'estimasi_sla_hari' => ['required', 'integer', 'min:1', 'max:365'],
            'status_aktif' => ['required', Rule::in([Kategori::STATUS_AKTIF, Kategori::STATUS_NONAKTIF])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 50 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah terdaftar.',
            'deskripsi_kategori.required' => 'Deskripsi kategori wajib diisi.',
            'deskripsi_kategori.max' => 'Deskripsi kategori maksimal 150 karakter.',
            'estimasi_sla_hari.required' => 'Estimasi SLA (hari) wajib diisi.',
            'estimasi_sla_hari.integer' => 'Estimasi SLA harus berupa angka hari.',
            'estimasi_sla_hari.min' => 'Estimasi SLA minimal 1 hari.',
            'estimasi_sla_hari.max' => 'Estimasi SLA maksimal 365 hari.',
            'status_aktif.required' => 'Status aktif wajib dipilih.',
            'status_aktif.in' => 'Status aktif tidak valid.',
        ];
    }
}

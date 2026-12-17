<?php

namespace App\Http\Requests\Admin;

use App\Models\Kecamatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KecamatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_kecamatan' => strtoupper(trim((string) $this->input('kode_kecamatan'))),
            'nama_kecamatan' => trim((string) $this->input('nama_kecamatan')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Kecamatan|null $kecamatan */
        $kecamatan = $this->route('kecamatan');

        return [
            'kode_kecamatan' => [
                'required',
                'string',
                'max:10',
                Rule::unique('kecamatan', 'kode_kecamatan')->ignore($kecamatan?->id_kecamatan, 'id_kecamatan'),
            ],
            'nama_kecamatan' => ['required', 'string', 'max:50'],
            'status_aktif' => ['required', Rule::in([Kecamatan::STATUS_AKTIF, Kecamatan::STATUS_NONAKTIF])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_kecamatan.required' => 'Kode kecamatan wajib diisi.',
            'kode_kecamatan.max' => 'Kode kecamatan maksimal 10 karakter.',
            'kode_kecamatan.unique' => 'Kode kecamatan sudah digunakan.',
            'nama_kecamatan.required' => 'Nama kecamatan wajib diisi.',
            'nama_kecamatan.max' => 'Nama kecamatan maksimal 50 karakter.',
            'status_aktif.required' => 'Status aktif wajib dipilih.',
            'status_aktif.in' => 'Status aktif tidak valid.',
        ];
    }
}

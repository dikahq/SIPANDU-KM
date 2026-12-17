<?php

namespace App\Http\Requests\Admin;

use App\Models\Kelurahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelurahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_kelurahan' => strtoupper(trim((string) $this->input('kode_kelurahan'))),
            'nama_kelurahan' => trim((string) $this->input('nama_kelurahan')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Kelurahan|null $kelurahan */
        $kelurahan = $this->route('kelurahan');

        return [
            'id_kecamatan' => ['required', 'integer', 'exists:kecamatan,id_kecamatan'],
            'kode_kelurahan' => [
                'required',
                'string',
                'max:10',
                Rule::unique('kelurahan', 'kode_kelurahan')->ignore($kelurahan?->id_kelurahan, 'id_kelurahan'),
            ],
            'nama_kelurahan' => ['required', 'string', 'max:50'],
            'kuota_tiket_aktif' => ['required', 'integer', 'min:1', 'max:1000'],
            'status_aktif' => ['required', Rule::in([Kelurahan::STATUS_AKTIF, Kelurahan::STATUS_NONAKTIF])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_kecamatan.required' => 'Kecamatan induk wajib dipilih.',
            'id_kecamatan.exists' => 'Kecamatan yang dipilih tidak ditemukan.',
            'kode_kelurahan.required' => 'Kode kelurahan wajib diisi.',
            'kode_kelurahan.max' => 'Kode kelurahan maksimal 10 karakter.',
            'kode_kelurahan.unique' => 'Kode kelurahan sudah digunakan.',
            'nama_kelurahan.required' => 'Nama kelurahan wajib diisi.',
            'nama_kelurahan.max' => 'Nama kelurahan maksimal 50 karakter.',
            'kuota_tiket_aktif.required' => 'Kuota tiket aktif wajib diisi.',
            'kuota_tiket_aktif.integer' => 'Kuota tiket aktif harus berupa bilangan bulat.',
            'kuota_tiket_aktif.min' => 'Kuota tiket aktif minimal 1.',
            'kuota_tiket_aktif.max' => 'Kuota tiket aktif maksimal 1000.',
            'status_aktif.required' => 'Status aktif wajib dipilih.',
            'status_aktif.in' => 'Status aktif tidak valid.',
        ];
    }
}

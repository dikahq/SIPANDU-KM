<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DisposisiPengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && $user->isAktif();
    }

    protected function prepareForValidation(): void
    {
        $pekerja = $this->input('id_pekerja');
        $this->merge([
            'id_pekerja' => ($pekerja === '' || $pekerja === null) ? null : $pekerja,
            'catatan_disposisi' => trim((string) $this->input('catatan_disposisi', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_kelurahan' => ['required', 'integer', 'exists:kelurahan,id_kelurahan'],
            'id_pekerja' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id_user')->where('role', User::ROLE_PEKERJA),
            ],
            'catatan_disposisi' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_kelurahan.required' => 'Kelurahan tujuan disposisi wajib dipilih.',
            'id_kelurahan.exists' => 'Kelurahan tujuan tidak ditemukan.',
            'id_pekerja.exists' => 'Pekerja wilayah yang dipilih tidak valid.',
            'catatan_disposisi.max' => 'Catatan disposisi maksimal 500 karakter.',
        ];
    }
}

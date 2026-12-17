<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class KoreksiKelurahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && $user->isAktif();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_kelurahan' => ['required', 'integer', 'exists:kelurahan,id_kelurahan'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_kelurahan.required' => 'Kelurahan tujuan koreksi wajib dipilih.',
            'id_kelurahan.exists' => 'Kelurahan yang dipilih tidak ditemukan.',
        ];
    }
}

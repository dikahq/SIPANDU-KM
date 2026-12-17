<?php

namespace App\Http\Requests\Pekerja;

use Illuminate\Foundation\Http\FormRequest;

class ReturPengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isPekerja()
            && $user->isAktif()
            && $user->id_kelurahan !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'catatan_retur' => trim((string) $this->input('catatan_retur')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan_retur' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_retur.required' => 'Catatan alasan retur wajib diisi (BR-08).',
            'catatan_retur.min' => 'Catatan retur minimal 5 karakter.',
            'catatan_retur.max' => 'Catatan retur maksimal 1000 karakter.',
        ];
    }
}

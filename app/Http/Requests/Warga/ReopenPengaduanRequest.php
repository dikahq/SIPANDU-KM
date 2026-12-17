<?php

namespace App\Http\Requests\Warga;

use Illuminate\Foundation\Http\FormRequest;

class ReopenPengaduanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isWarga() && $user->isAktif();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'alasan_reopen' => trim((string) $this->input('alasan_reopen')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'alasan_reopen' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_reopen.required' => 'Alasan reopen wajib diisi.',
            'alasan_reopen.min' => 'Alasan reopen minimal 10 karakter.',
            'alasan_reopen.max' => 'Alasan reopen maksimal 1000 karakter.',
        ];
    }
}

<?php

namespace App\Http\Requests\Warga;

use Illuminate\Foundation\Http\FormRequest;

class KonfirmasiSelesaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isWarga() && $user->isAktif();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'catatan_konfirmasi' => trim((string) $this->input('catatan_konfirmasi', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating_warga' => ['required', 'integer', 'min:1', 'max:5'],
            'catatan_konfirmasi' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating_warga.required' => 'Rating kepuasan (1 sampai 5 bintang) wajib dipilih.',
            'rating_warga.integer' => 'Rating harus berupa angka bulat antara 1 sampai 5.',
            'rating_warga.min' => 'Rating minimal 1 bintang.',
            'rating_warga.max' => 'Rating maksimal 5 bintang.',
            'catatan_konfirmasi.max' => 'Catatan konfirmasi maksimal 500 karakter.',
        ];
    }
}

<?php

namespace App\Http\Requests\Pekerja;

use Illuminate\Foundation\Http\FormRequest;

class SelesaikanPengaduanRequest extends FormRequest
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
            'catatan_penyelesaian' => trim((string) $this->input('catatan_penyelesaian')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan_penyelesaian' => ['required', 'string', 'min:10', 'max:1000'],
            'foto_bukti_tindakan' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan_penyelesaian.required' => 'Catatan penyelesaian pekerjaan wajib diisi (BR-09).',
            'catatan_penyelesaian.min' => 'Catatan penyelesaian minimal 10 karakter.',
            'catatan_penyelesaian.max' => 'Catatan penyelesaian maksimal 1000 karakter.',
            'foto_bukti_tindakan.required' => 'Foto bukti penyelesaian wajib diunggah (BR-09).',
            'foto_bukti_tindakan.file' => 'Foto bukti penyelesaian harus berupa file.',
            'foto_bukti_tindakan.image' => 'Foto bukti penyelesaian harus berupa gambar.',
            'foto_bukti_tindakan.mimes' => 'Format foto bukti penyelesaian harus JPG, JPEG, atau PNG.',
            'foto_bukti_tindakan.max' => 'Ukuran foto bukti penyelesaian maksimal 2 MB.',
        ];
    }
}

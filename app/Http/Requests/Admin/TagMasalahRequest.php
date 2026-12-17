<?php

namespace App\Http\Requests\Admin;

use App\Models\TagMasalah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagMasalahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_tag' => trim((string) $this->input('nama_tag')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var TagMasalah|null $tag */
        $tag = $this->route('tag');

        return [
            'nama_tag' => [
                'required',
                'string',
                'max:40',
                Rule::unique('tag_masalah', 'nama_tag')->ignore($tag?->id_tag, 'id_tag'),
            ],
            'tingkat_urgensi' => [
                'required',
                Rule::in([
                    TagMasalah::URGENSI_RENDAH,
                    TagMasalah::URGENSI_SEDANG,
                    TagMasalah::URGENSI_TINGGI,
                ]),
            ],
            'status_aktif' => ['required', Rule::in([TagMasalah::STATUS_AKTIF, TagMasalah::STATUS_NONAKTIF])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_tag.required' => 'Nama tag wajib diisi.',
            'nama_tag.max' => 'Nama tag maksimal 40 karakter.',
            'nama_tag.unique' => 'Nama tag sudah terdaftar.',
            'tingkat_urgensi.required' => 'Tingkat urgensi wajib dipilih.',
            'tingkat_urgensi.in' => 'Tingkat urgensi tidak valid.',
            'status_aktif.required' => 'Status aktif wajib dipilih.',
            'status_aktif.in' => 'Status aktif tidak valid.',
        ];
    }
}

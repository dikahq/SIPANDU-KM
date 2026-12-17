<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PekerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nik' => trim((string) $this->input('nik')),
            'nama_lengkap' => trim((string) $this->input('nama_lengkap')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'no_telepon' => trim((string) $this->input('no_telepon')),
            'alamat_lengkap' => trim((string) $this->input('alamat_lengkap')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $pekerja */
        $pekerja = $this->route('pekerja');
        $isUpdate = $pekerja !== null;

        return [
            'id_kelurahan' => ['required', 'integer', 'exists:kelurahan,id_kelurahan'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('users', 'nik')->ignore($pekerja?->id_user, 'id_user'),
            ],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($pekerja?->id_user, 'id_user'),
            ],
            'no_telepon' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]{8,15}$/'],
            'alamat_lengkap' => ['required', 'string', 'max:150'],
            'status_akun' => ['required', Rule::in([User::STATUS_AKTIF, User::STATUS_NONAKTIF])],
            'password' => [
                $isUpdate ? 'nullable' : 'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_kelurahan.required' => 'Penempatan kelurahan wajib dipilih.',
            'id_kelurahan.exists' => 'Kelurahan yang dipilih tidak ditemukan.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
            'nik.unique' => 'NIK sudah terdaftar pada sistem.',
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'nama_lengkap.max' => 'Nama lengkap maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah terdaftar pada sistem.',
            'no_telepon.required' => 'Nomor telepon wajib diisi.',
            'no_telepon.max' => 'Nomor telepon maksimal 15 karakter.',
            'no_telepon.regex' => 'Format nomor telepon tidak valid.',
            'alamat_lengkap.required' => 'Alamat lengkap wajib diisi.',
            'alamat_lengkap.max' => 'Alamat lengkap maksimal 150 karakter.',
            'status_akun.required' => 'Status akun wajib dipilih.',
            'status_akun.in' => 'Status akun tidak valid.',
            'password.required' => 'Kata sandi wajib diisi untuk akun pekerja baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}

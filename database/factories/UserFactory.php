<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_kelurahan' => null,
            'nik' => fake()->unique()->numerify('################'),
            'nama_lengkap' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'no_telepon' => fake()->numerify('08##########'),
            'alamat_lengkap' => fake()->streetAddress(),
            'role' => User::ROLE_WARGA,
            'status_akun' => User::STATUS_AKTIF,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_ADMIN,
            'id_kelurahan' => null,
        ]);
    }

    public function pekerja(int $kelurahanId): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_PEKERJA,
            'id_kelurahan' => $kelurahanId,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => [
            'status_akun' => User::STATUS_NONAKTIF,
        ]);
    }
}

<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'role' => 'mahasiswa',
            'nama' => fake()->name(),
            'email' => fake()->unique()->userName() . '@students.usu.ac.id',
            'password' => 'password',
            'nim' => (string) fake()->unique()->numerify('2314#####'),
            'prodi' => 'Teknologi Informasi',
            'remember_token' => Str::random(10),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'cedula' => 'V-'.fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'rol' => 'cajero',
            'password' => static::$password ??= Hash::make('password'),
            'pregunta_seguridad' => '¿Ciudad de nacimiento?',
            'respuesta_seguridad' => 'guacara',
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }
}

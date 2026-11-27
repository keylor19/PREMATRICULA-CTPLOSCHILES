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
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'admin',
        ]);
    }

    /**
     * Indicate that the user is a docente (default role).
     */
    public function docente(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'docente',
        ]);
    }

    /**
     * Indicate that the user is an auxiliar administrativa.
     */
    public function auxiliar(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'auxiliar',
        ]);
    }

    /**
     * Indicate that the user is the superadmin (único rol que puede borrar períodos).
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'rol' => 'superadmin',
        ]);
    }
}

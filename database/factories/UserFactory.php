<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => (string) fake()->unique()->numberBetween(1000, 99999),
            'name' => fake()->name(),
            'role' => Role::Operator,
            'is_active' => true,
        ];
    }

    public function admin(string $pin = '123456'): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::Admin,
            'pin' => $pin,
        ]);
    }

    public function superAdmin(string $pin = '123456'): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::SuperAdmin,
            'pin' => $pin,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}

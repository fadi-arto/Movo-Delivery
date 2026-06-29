<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('05########'),
            'email' => null,
            'password' => null,
            'address' => fake()->address(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'role' => UserRole::Customer,
            'is_verified' => true,
            'is_registered' => true,
        ];
    }

    public function driver(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Driver,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->unique()->numerify('05########'),
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'password' => null,
            'is_verified' => true,
            'is_registered' => true,
        ]);
    }

    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Customer,
            'email' => null,
            'password' => null,
            'is_verified' => true,
            'is_registered' => true,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => null,
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'role' => UserRole::Customer,
            'email' => null,
            'password' => null,
            'is_verified' => true,
            'is_registered' => false,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Admin,
            'email' => config('seeding.admin.email') ?? fake()->unique()->safeEmail(),
            'phone' => null,
            'address' => null,
            'latitude' => null,
            'longitude' => null,
            'password' => Hash::make(config('seeding.admin.password')),
            'is_verified' => true,
            'is_registered' => true,
        ]);
    }
}

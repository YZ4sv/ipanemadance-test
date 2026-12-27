<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Src\Identity\Domain\Enum\UserRole;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'role' => UserRole::Client,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '+79'.fake()->unique()->numerify('#########'),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => UserRole::Admin]);
    }

    public function master(): static
    {
        return $this->state(fn () => ['role' => UserRole::Master]);
    }
}

<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'Username' => fake()->unique()->userName(),
            'Email' => fake()->unique()->safeEmail(),
            'Password' => 'password',
            'Role' => 'Staff',
            'Status' => 'Active',
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['Role' => 'Admin']);
    }

    public function staff(): static
    {
        return $this->state(fn () => ['Role' => 'Staff']);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['Status' => 'Inactive']);
    }
}

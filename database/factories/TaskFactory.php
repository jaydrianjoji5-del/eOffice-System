<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'Task_Description' => fake()->sentence(),
            'Status' => 'Assigned',
            'User_ID' => User::factory(),
        ];
    }
}

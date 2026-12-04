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
    public function definition(): array
    {
        $due = now()->toDateString();

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'due_date' => $due,
            'first_due_date' => $due,
            'completed_at' => null,
        ];
    }

    public function dueOn(string $date): static
    {
        return $this->state(fn () => ['due_date' => $date, 'first_due_date' => $date]);
    }

    public function completed(?string $at = null): static
    {
        return $this->state(fn () => ['completed_at' => $at ?? now()]);
    }
}

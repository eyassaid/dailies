<?php

namespace Database\Factories;

use App\Enums\GoalFrequency;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    public function definition(): array
    {
        $min = fake()->numberBetween(1, 5);

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'frequency' => GoalFrequency::Daily,
            'unit' => fake()->randomElement([null, 'glasses', 'pages', 'km']),
            'min_target' => $min,
            'max_target' => $min + fake()->numberBetween(0, 5),
        ];
    }

    public function daily(): static
    {
        return $this->state(fn () => ['frequency' => GoalFrequency::Daily]);
    }

    public function weekly(): static
    {
        return $this->state(fn () => ['frequency' => GoalFrequency::Weekly]);
    }

    public function monthly(): static
    {
        return $this->state(fn () => ['frequency' => GoalFrequency::Monthly]);
    }

    public function targets(int $min, int $max): static
    {
        return $this->state(fn () => ['min_target' => $min, 'max_target' => $max]);
    }
}

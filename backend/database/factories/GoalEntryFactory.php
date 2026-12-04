<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\GoalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoalEntry>
 */
class GoalEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'goal_id' => Goal::factory(),
            'period_start' => now()->toDateString(),
            'value' => fake()->numberBetween(0, 5),
        ];
    }
}

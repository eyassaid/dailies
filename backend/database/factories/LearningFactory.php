<?php

namespace Database\Factories;

use App\Models\Learning;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Learning>
 */
class LearningFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'learning_category_id' => null,
            'title' => fake()->sentence(4),
            'body' => fake()->paragraphs(2, true),
            'learned_on' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
        ];
    }
}

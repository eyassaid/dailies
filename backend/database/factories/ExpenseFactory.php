<?php

namespace Database\Factories;

use App\Enums\ExpenseCategory;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 1, 300),
            'category' => fake()->randomElement(ExpenseCategory::cases()),
            'spent_on' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'notes' => null,
        ];
    }
}

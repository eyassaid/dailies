<?php

namespace Database\Factories;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bill>
 */
class BillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->company().' bill',
            'amount' => fake()->randomFloat(2, 5, 500),
            'paid_on' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'expires_on' => null,
            'notes' => null,
            'image_path' => 'bills/'.fake()->uuid().'.jpg',
            'image_size' => fake()->numberBetween(50_000, 500_000),
        ];
    }
}

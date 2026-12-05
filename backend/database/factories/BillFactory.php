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
            'expires_on' => null,
            'image_path' => 'bills/'.fake()->uuid().'.jpg',
            'image_size' => fake()->numberBetween(50_000, 500_000),
        ];
    }
}

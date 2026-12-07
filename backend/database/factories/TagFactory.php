<?php

namespace Database\Factories;

use App\Enums\TagType;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => TagType::Diary,
            'name' => Tag::normalizeName(fake()->unique()->word()),
        ];
    }

    public function learning(): static
    {
        return $this->state(['type' => TagType::Learning]);
    }
}

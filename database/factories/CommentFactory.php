<?php

namespace Database\Factories;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recipe_id' => Recipe::factory()->published(),
            'user_id' => User::factory(),
            'locale' => 'fr',
            'body' => fake()->paragraph(),
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => ['status' => CommentStatus::Hidden]);
    }
}

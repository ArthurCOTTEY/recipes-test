<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\RecipeStatus;
use App\Enums\Unit;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Localization\Localizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'original_locale' => 'fr',
            'difficulty' => fake()->randomElement(Difficulty::cases()),
            'prep_minutes' => fake()->numberBetween(5, 45),
            'cook_minutes' => fake()->numberBetween(0, 120),
            'rest_minutes' => 0,
            'servings' => fake()->numberBetween(1, 8),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RecipeStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }

    public function status(RecipeStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }

    /**
     * @param  list<string>|null  $locales
     */
    public function translated(?array $locales = null): static
    {
        return $this->afterCreating(function (Recipe $recipe) use ($locales): void {
            $title = ucfirst(fake()->unique()->word().' '.fake()->word().' '.fake()->word());

            foreach ($locales ?? app(Localizer::class)->codes() as $locale) {
                $recipe->translations()->create([
                    'locale' => $locale,
                    'title' => "{$title} {$locale}",
                    'summary' => fake()->sentence(12),
                    'intro' => fake()->paragraph(),
                ]);
            }
        });
    }

    /**
     * Adds ingredients and steps translated in the given locales.
     *
     * @param  list<string>|null  $locales
     */
    public function withContent(int $ingredients = 3, int $steps = 3, ?array $locales = null): static
    {
        return $this->afterCreating(function (Recipe $recipe) use ($ingredients, $steps, $locales): void {
            $locales ??= app(Localizer::class)->codes();

            for ($position = 1; $position <= $ingredients; $position++) {
                $line = $recipe->ingredients()->create([
                    'ingredient_id' => Ingredient::factory()->translated($locales)->create()->id,
                    'quantity' => fake()->randomElement([1, 2, 150, 250, 0.5]),
                    'unit' => fake()->randomElement([Unit::Gram, Unit::Piece, Unit::Tablespoon, null]),
                    'position' => $position,
                ]);

                foreach ($locales as $locale) {
                    $line->translations()->create(['locale' => $locale, 'note' => null]);
                }
            }

            for ($position = 1; $position <= $steps; $position++) {
                $step = $recipe->steps()->create(['position' => $position]);

                foreach ($locales as $locale) {
                    $step->translations()->create(['locale' => $locale, 'instruction' => fake()->paragraph()]);
                }
            }
        });
    }
}

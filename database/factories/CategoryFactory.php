<?php

namespace Database\Factories;

use App\Models\Category;
use App\Services\Localization\Localizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'position' => fake()->numberBetween(0, 20),
        ];
    }

    /**
     * @param  list<string>|null  $locales
     */
    public function translated(?array $locales = null): static
    {
        return $this->afterCreating(function (Category $category) use ($locales): void {
            $name = ucfirst(fake()->unique()->word().' '.fake()->word());

            foreach ($locales ?? app(Localizer::class)->codes() as $locale) {
                $category->translations()->create([
                    'locale' => $locale,
                    'name' => "{$name} {$locale}",
                    'description' => fake()->sentence(),
                ]);
            }
        });
    }
}

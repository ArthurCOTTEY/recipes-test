<?php

namespace Database\Factories;

use App\Models\Ingredient;
use App\Services\Localization\Localizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ingredient>
 */
class IngredientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'default_unit' => null,
        ];
    }

    /**
     * @param  list<string>|null  $locales
     */
    public function translated(?array $locales = null): static
    {
        return $this->afterCreating(function (Ingredient $ingredient) use ($locales): void {
            $name = fake()->unique()->word();

            foreach ($locales ?? app(Localizer::class)->codes() as $locale) {
                $ingredient->translations()->create([
                    'locale' => $locale,
                    'name' => "{$name} {$locale}",
                    'plural_name' => "{$name}s {$locale}",
                ]);
            }
        });
    }
}

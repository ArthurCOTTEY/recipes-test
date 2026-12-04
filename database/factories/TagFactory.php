<?php

namespace Database\Factories;

use App\Enums\TagType;
use App\Models\Tag;
use App\Services\Localization\Localizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(TagType::cases()),
        ];
    }

    /**
     * @param  list<string>|null  $locales
     */
    public function translated(?array $locales = null): static
    {
        return $this->afterCreating(function (Tag $tag) use ($locales): void {
            $name = fake()->unique()->word();

            foreach ($locales ?? app(Localizer::class)->codes() as $locale) {
                $tag->translations()->create(['locale' => $locale, 'name' => "{$name} {$locale}"]);
            }
        });
    }
}

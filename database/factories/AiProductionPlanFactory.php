<?php

namespace Database\Factories;

use App\Models\AiProductionPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiProductionPlan>
 */
class AiProductionPlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Plan '.fake()->word(),
            'is_active' => true,
            'recipes_per_run' => 2,
            'source_locale' => 'fr',
            'locales' => ['en'],
            'themes' => ['soupe de saison', 'dessert au chocolat', 'salade composée'],
            'auto_publish' => false,
            'with_image' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}

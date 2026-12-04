<?php

namespace Database\Factories;

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use App\Models\AiGeneration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiGeneration>
 */
class AiGenerationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => AiGenerationType::Recipe,
            'status' => AiGenerationStatus::Succeeded,
            'provider' => 'openai',
            'model' => 'test-model',
            'locale' => 'fr',
            'prompt_version' => 'v1',
            'input' => ['theme' => fake()->words(3, true)],
            'cost_usd' => '0.010000',
            'started_at' => now(),
            'finished_at' => now(),
        ];
    }

    public function costing(float $usd): static
    {
        return $this->state(fn (array $attributes) => ['cost_usd' => number_format($usd, 6, '.', '')]);
    }
}

<?php

namespace App\Actions\Recipes;

use App\Enums\Difficulty;
use App\Enums\Unit;

/**
 * Validated recipe content written in one locale.
 */
final readonly class RecipeInput
{
    /**
     * @param  list<int>  $tags
     * @param  list<array{id: int|null, ingredient_id: int, quantity: string|null, unit: Unit|null, note: string|null, is_optional: bool}>  $ingredients
     * @param  list<array{id: int|null, instruction: string, duration_minutes: int|null}>  $steps
     */
    public function __construct(
        public string $locale,
        public string $title,
        public string $summary,
        public ?string $intro,
        public ?string $tips,
        public ?int $categoryId,
        public Difficulty $difficulty,
        public int $prepMinutes,
        public int $cookMinutes,
        public int $restMinutes,
        public int $servings,
        public array $tags,
        public array $ingredients,
        public array $steps,
    ) {}
}

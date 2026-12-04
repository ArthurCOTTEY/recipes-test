<?php

namespace App\Models;

use App\Enums\Unit;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $quantity
 * @property Unit|null $unit
 */
#[Fillable(['ingredient_id', 'quantity', 'unit', 'position', 'is_optional'])]
class RecipeIngredient extends Model
{
    /** @use HasTranslations<RecipeIngredientTranslation> */
    use HasTranslations;

    protected function translationModel(): string
    {
        return RecipeIngredientTranslation::class;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit' => Unit::class,
            'is_optional' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }
}

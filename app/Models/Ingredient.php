<?php

namespace App\Models;

use App\Enums\Unit;
use App\Models\Concerns\HasTranslations;
use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Unit|null $default_unit
 * @property int|null $recipe_ingredients_count
 */
#[Fillable(['default_unit'])]
class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    /** @use HasTranslations<IngredientTranslation> */
    use HasTranslations;

    protected function translationModel(): string
    {
        return IngredientTranslation::class;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['default_unit' => Unit::class];
    }

    /**
     * Recipe lines using this ingredient.
     *
     * @return HasMany<RecipeIngredient, $this>
     */
    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}

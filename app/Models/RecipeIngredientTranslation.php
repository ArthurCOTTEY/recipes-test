<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'note', 'group_label'])]
class RecipeIngredientTranslation extends Model
{
    /**
     * @return BelongsTo<RecipeIngredient, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(RecipeIngredient::class, 'recipe_ingredient_id');
    }
}

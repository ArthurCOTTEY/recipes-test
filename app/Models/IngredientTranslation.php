<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueLocalizedSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'name', 'plural_name', 'slug'])]
class IngredientTranslation extends Model
{
    use HasUniqueLocalizedSlug;

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'ingredient_id');
    }

    protected function slugSource(): string
    {
        return 'name';
    }
}

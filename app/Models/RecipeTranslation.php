<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueLocalizedSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'title', 'slug', 'summary', 'intro', 'tips', 'seo_title', 'seo_description', 'origin', 'reviewed_at'])]
class RecipeTranslation extends Model
{
    use HasUniqueLocalizedSlug;

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Recipe::class, 'recipe_id');
    }

    protected function slugSource(): string
    {
        return 'title';
    }
}

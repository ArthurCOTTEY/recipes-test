<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['position', 'duration_minutes'])]
class RecipeStep extends Model
{
    /** @use HasTranslations<RecipeStepTranslation> */
    use HasTranslations;

    protected function translationModel(): string
    {
        return RecipeStepTranslation::class;
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}

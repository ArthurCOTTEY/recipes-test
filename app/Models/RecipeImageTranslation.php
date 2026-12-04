<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['locale', 'alt'])]
class RecipeImageTranslation extends Model
{
    /**
     * @return BelongsTo<RecipeImage, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(RecipeImage::class, 'recipe_image_id');
    }
}

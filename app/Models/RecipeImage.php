<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['disk', 'path', 'width', 'height', 'is_cover', 'position', 'source'])]
class RecipeImage extends Model
{
    /** @use HasTranslations<RecipeImageTranslation> */
    use HasTranslations;

    protected function translationModel(): string
    {
        return RecipeImageTranslation::class;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    /**
     * @return BelongsTo<Recipe, $this>
     */
    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}

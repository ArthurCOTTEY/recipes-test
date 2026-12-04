<?php

namespace App\Models;

use App\Enums\TagType;
use App\Models\Concerns\HasTranslations;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property TagType $type
 */
#[Fillable(['type'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;

    /** @use HasTranslations<TagTranslation> */
    use HasTranslations;

    protected function translationModel(): string
    {
        return TagTranslation::class;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => TagType::class];
    }

    /**
     * @return BelongsToMany<Recipe, $this>
     */
    public function recipes(): BelongsToMany
    {
        return $this->belongsToMany(Recipe::class);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $recipe_id
 * @property string $disk
 * @property string $path
 * @property int|null $width
 * @property int|null $height
 * @property list<array{width: int, height: int, path: string}>|null $variants
 * @property bool $is_cover
 * @property int $position
 * @property string $source
 * @property CarbonImmutable|null $processed_at
 */
#[Fillable(['disk', 'path', 'width', 'height', 'variants', 'is_cover', 'position', 'source', 'processed_at'])]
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
        return [
            'is_cover' => 'boolean',
            'variants' => 'array',
            'processed_at' => 'datetime',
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
     * Images that were re-encoded and can be shown publicly.
     *
     * @param  Builder<RecipeImage>  $query
     */
    public function scopeProcessed(Builder $query): void
    {
        $query->whereNotNull('processed_at');
    }

    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }

    /**
     * Responsive "srcset" built from the WebP variants.
     */
    public function srcset(): ?string
    {
        if (blank($this->variants)) {
            return null;
        }

        return collect($this->variants)
            ->map(fn (array $variant): string => Storage::disk($this->disk)->url($variant['path']).' '.$variant['width'].'w')
            ->implode(', ');
    }

    /**
     * Every stored file of this image (variants and current path).
     *
     * @return list<string>
     */
    public function storedPaths(): array
    {
        return array_values(array_unique([
            $this->path,
            ...array_column($this->variants ?? [], 'path'),
        ]));
    }
}

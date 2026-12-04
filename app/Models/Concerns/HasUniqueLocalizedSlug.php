<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Translation models with a slug unique per locale, generated from a source
 * attribute (title or name) when none is provided.
 *
 * @mixin Model
 */
trait HasUniqueLocalizedSlug
{
    abstract protected function slugSource(): string;

    protected static function bootHasUniqueLocalizedSlug(): void
    {
        static::saving(function (Model $translation): void {
            /** @var self&Model $translation */
            if (blank($translation->getAttribute('slug'))) {
                $translation->setAttribute('slug', $translation->uniqueSlug((string) $translation->getAttribute($translation->slugSource())));
            }
        });
    }

    public function uniqueSlug(string $value): string
    {
        $base = Str::limit(Str::slug($value, '-', (string) $this->getAttribute('locale')), 150, '') ?: 'item';
        $slug = $base;
        $suffix = 2;

        while ($this->newQuery()
            ->where('locale', $this->getAttribute('locale'))
            ->where('slug', $slug)
            ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}

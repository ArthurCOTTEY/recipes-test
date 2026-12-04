<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A model whose textual content lives in a "{Model}Translation" model,
 * one row per locale (see DATABASE.md).
 *
 * @template TTranslation of Model
 */
trait HasTranslations
{
    /**
     * @return class-string<TTranslation>
     */
    abstract protected function translationModel(): string;

    /**
     * @return HasMany<TTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany($this->translationModel());
    }

    /**
     * Translation in the given locale (current locale by default), without fallback.
     *
     * @return TTranslation|null
     */
    public function translation(?string $locale = null): ?Model
    {
        $locale ??= app()->getLocale();

        /** @var Collection<int, TTranslation> $translations */
        $translations = $this->relationLoaded('translations')
            ? $this->getRelation('translations')
            : $this->translations()->get();

        return $translations->firstWhere('locale', $locale);
    }

    /**
     * Translation in the given locale, else the fallback locale, else any.
     *
     * @return TTranslation|null
     */
    public function translationOrFallback(?string $locale = null): ?Model
    {
        /** @var string $fallback */
        $fallback = config('app.fallback_locale');

        if ($translation = $this->translation($locale) ?? $this->translation($fallback)) {
            return $translation;
        }

        /** @var Collection<int, TTranslation> $translations */
        $translations = $this->relationLoaded('translations')
            ? $this->getRelation('translations')
            : $this->translations()->get();

        return $translations->first();
    }

    /**
     * Only models translated in the given locale.
     *
     * @param  Builder<static>  $query
     */
    public function scopeTranslatedIn(Builder $query, ?string $locale = null): void
    {
        $query->whereHas('translations', fn (Builder $translations) => $translations->where('locale', $locale ?? app()->getLocale()));
    }

    /**
     * Eager load only the translations of the given locales (current locale by default).
     *
     * @param  Builder<static>  $query
     * @param  list<string>|string|null  $locales
     */
    public function scopeWithTranslation(Builder $query, array|string|null $locales = null): void
    {
        $locales = (array) ($locales ?? app()->getLocale());

        $query->with(['translations' => fn (HasMany $translations) => $translations->whereIn('locale', $locales)]);
    }
}

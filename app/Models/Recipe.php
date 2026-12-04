<?php

namespace App\Models;

use App\Enums\Difficulty;
use App\Enums\RecipeSource;
use App\Enums\RecipeStatus;
use App\Models\Concerns\HasTranslations;
use Carbon\CarbonImmutable;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $category_id
 * @property RecipeStatus $status
 * @property RecipeSource $source
 * @property string $original_locale
 * @property Difficulty $difficulty
 * @property int $prep_minutes
 * @property int $cook_minutes
 * @property int $rest_minutes
 * @property int $servings
 * @property CarbonImmutable|null $published_at
 * @property string $rating_avg
 * @property int $ratings_count
 * @property int $favorites_count
 * @property int $comments_count
 * @property string|null $rejection_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'category_id', 'original_locale', 'difficulty', 'prep_minutes', 'cook_minutes',
    'rest_minutes', 'servings',
])]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory;

    /** @use HasTranslations<RecipeTranslation> */
    use HasTranslations;

    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'source' => 'human',
        'difficulty' => 'easy',
    ];

    protected function translationModel(): string
    {
        return RecipeTranslation::class;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecipeStatus::class,
            'source' => RecipeSource::class,
            'difficulty' => Difficulty::class,
            'published_at' => 'datetime',
            'rating_avg' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<RecipeIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('position');
    }

    /**
     * @return HasMany<RecipeStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(RecipeStep::class)->orderBy('position');
    }

    /**
     * @return HasMany<RecipeImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(RecipeImage::class)->orderBy('position');
    }

    /**
     * @return HasOne<RecipeImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(RecipeImage::class)->where('is_cover', true)->whereNotNull('processed_at');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withPivot('created_at');
    }

    /**
     * Recipes visible to the public.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', RecipeStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * @return MorphMany<AiGeneration, $this>
     */
    public function aiGenerations(): MorphMany
    {
        return $this->morphMany(AiGeneration::class, 'subject');
    }

    /**
     * Relations needed to display recipe cards in the given locale. Private
     * lists (favorites, collections, feed) pass $withFallback so that a recipe
     * missing from the current locale is shown in another language.
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeWithCardRelations(Builder $query, ?string $locale = null, bool $withFallback = false): void
    {
        $locale ??= app()->getLocale();
        $onlyLocale = fn ($translations) => $translations->where('locale', $locale);

        $query->with([
            'translations' => $withFallback ? fn ($translations) => $translations : $onlyLocale,
            'coverImage.translations' => $onlyLocale,
            'category.translations' => $onlyLocale,
        ]);
    }

    /**
     * Relations needed by the public recipe page (all locales for alternates).
     *
     * @param  Builder<Recipe>  $query
     */
    public function scopeWithPageRelations(Builder $query, ?string $locale = null): void
    {
        $locale ??= app()->getLocale();
        $onlyLocale = fn ($translations) => $translations->where('locale', $locale);

        $query->with([
            'translations',
            'author',
            'category.translations' => $onlyLocale,
            'images' => fn ($images) => $images->whereNotNull('processed_at'),
            'images.translations' => $onlyLocale,
            'ingredients.translations' => $onlyLocale,
            'ingredients.ingredient.translations',
            'steps.translations' => $onlyLocale,
            'tags.translations' => $onlyLocale,
        ]);
    }

    public function isPublished(): bool
    {
        return $this->status === RecipeStatus::Published
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function totalMinutes(): int
    {
        return $this->prep_minutes + $this->cook_minutes + $this->rest_minutes;
    }
}

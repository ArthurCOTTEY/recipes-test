<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\AiProductionPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Scheduled AI production: N recipes per daily run, drawn from a list of themes.
 *
 * @property int $id
 * @property string $name
 * @property bool $is_active
 * @property int $recipes_per_run
 * @property string $source_locale
 * @property list<string> $locales
 * @property list<string> $themes
 * @property bool $auto_publish
 * @property bool $with_image
 * @property int $runs_count
 * @property CarbonImmutable|null $last_run_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'is_active', 'recipes_per_run', 'source_locale', 'locales', 'themes', 'auto_publish', 'with_image'])]
class AiProductionPlan extends Model
{
    /** @use HasFactory<AiProductionPlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'locales' => 'array',
            'themes' => 'array',
            'auto_publish' => 'boolean',
            'with_image' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<AiGeneration, $this>
     */
    public function generations(): HasMany
    {
        return $this->hasMany(AiGeneration::class, 'production_plan_id');
    }

    /**
     * @param  Builder<AiProductionPlan>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}

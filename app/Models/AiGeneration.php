<?php

namespace App\Models;

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use Carbon\CarbonImmutable;
use Database\Factories\AiGenerationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Audit trail of one AI call: input, output, usage, cost and quality report.
 *
 * @property int $id
 * @property AiGenerationType $type
 * @property AiGenerationStatus $status
 * @property string $provider
 * @property string|null $model
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property int|null $requested_by
 * @property int|null $production_plan_id
 * @property string|null $locale
 * @property string $prompt_version
 * @property array<string, mixed> $input
 * @property array<string, mixed>|null $output
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $images_count
 * @property string $cost_usd
 * @property array<string, mixed>|null $quality_report
 * @property string|null $error
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'type', 'status', 'provider', 'model', 'subject_type', 'subject_id', 'requested_by', 'production_plan_id',
    'locale', 'prompt_version', 'input', 'output', 'input_tokens', 'output_tokens', 'images_count', 'cost_usd',
    'quality_report', 'error', 'started_at', 'finished_at',
])]
class AiGeneration extends Model
{
    /** @use HasFactory<AiGenerationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AiGenerationType::class,
            'status' => AiGenerationStatus::class,
            'input' => 'array',
            'output' => 'array',
            'quality_report' => 'array',
            'cost_usd' => 'decimal:6',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<AiProductionPlan, $this>
     */
    public function productionPlan(): BelongsTo
    {
        return $this->belongsTo(AiProductionPlan::class);
    }

    /**
     * Generations whose cost counts towards the budget since the given moment.
     *
     * @param  Builder<AiGeneration>  $query
     */
    public function scopeSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('created_at', '>=', $since);
    }
}

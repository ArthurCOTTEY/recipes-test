<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateAiRecipeRequest;
use App\Models\AiGeneration;
use App\Models\AiProductionPlan;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Ai\AiRecipeAssistant;
use App\Services\Ai\BudgetGuard;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Localization\Localizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AI cockpit: provider state, spending, generation history, on-demand
 * generation and production plans.
 */
class AiController extends Controller
{
    public function index(Request $request, AiProvider $provider, BudgetGuard $budget, Localizer $localizer): Response
    {
        Gate::authorize('manage-ai');

        $status = AiGenerationStatus::tryFrom((string) $request->query('status'));
        $type = AiGenerationType::tryFrom((string) $request->query('type'));

        $generations = AiGeneration::query()
            ->with(['subject' => fn (MorphTo $morph) => $morph->morphWith([Recipe::class => ['translations']])])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/ai/index', [
            'provider' => [
                'name' => $provider->name(),
                'unavailableReason' => $provider->unavailableReason(),
                'textModel' => $provider->textModel(),
                'imageModel' => $provider->imageModel(),
                'autoPublish' => (bool) config('ai.auto_publish'),
            ],
            'budget' => $budget->usage(),
            'costs' => $this->costs(),
            'filters' => ['status' => $status?->value, 'type' => $type?->value],
            'generations' => JsonResource::collection($generations->through(fn (AiGeneration $generation): array => $this->generation($generation))),
            'plans' => AiProductionPlan::query()->latest('id')->get()->map(fn (AiProductionPlan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'isActive' => $plan->is_active,
                'recipesPerRun' => $plan->recipes_per_run,
                'sourceLocale' => $plan->source_locale,
                'locales' => $plan->locales,
                'themes' => $plan->themes,
                'autoPublish' => $plan->auto_publish,
                'withImage' => $plan->with_image,
                'lastRunAt' => $plan->last_run_at?->toIso8601String(),
            ]),
            'locales' => $localizer->options(),
            'statuses' => array_column(AiGenerationStatus::cases(), 'value'),
            'types' => array_column(AiGenerationType::cases(), 'value'),
        ]);
    }

    public function store(GenerateAiRecipeRequest $request, AiRecipeAssistant $assistant): RedirectResponse
    {
        Gate::authorize('manage-ai');

        /** @var list<string> $locales */
        $locales = $request->array('locales');

        $assistant->generateRecipe(
            theme: $request->string('theme')->trim()->toString(),
            locale: $request->string('locale')->toString(),
            locales: $locales,
            withImage: $request->boolean('with_image'),
            autoPublish: $request->boolean('auto_publish'),
            requester: $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ai.queued')]);

        return to_route('admin.ai.index');
    }

    /**
     * Spending per day (last 30 days) and per month (last 6 months), in UTC.
     *
     * @return array{daily: list<array{period: string, cost: float, count: int, failed: int}>, monthly: list<array{period: string, cost: float, count: int, failed: int}>}
     */
    private function costs(): array
    {
        $report = fn (string $format, CarbonImmutable $since): array => array_values(AiGeneration::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE_FORMAT(created_at, ?) as period', [$format])
            ->selectRaw('SUM(cost_usd) as cost, COUNT(*) as count')
            ->selectRaw('SUM(status = ?) as failed', [AiGenerationStatus::Failed->value])
            ->groupBy('period')
            ->orderByDesc('period')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'period' => (string) $row->period,
                'cost' => round((float) $row->cost, 4),
                'count' => (int) $row->count,
                'failed' => (int) $row->failed,
            ])
            ->all());

        return [
            'daily' => $report('%Y-%m-%d', CarbonImmutable::now()->subDays(29)->startOfDay()),
            'monthly' => $report('%Y-%m', CarbonImmutable::now()->subMonths(5)->startOfMonth()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function generation(AiGeneration $generation): array
    {
        $recipe = $generation->subject instanceof Recipe ? $generation->subject : null;
        /** @var RecipeTranslation|null $translation */
        $translation = $recipe?->translationOrFallback($recipe->original_locale);

        return [
            'id' => $generation->id,
            'type' => $generation->type->value,
            'status' => $generation->status->value,
            'provider' => $generation->provider,
            'model' => $generation->model,
            'locale' => $generation->locale,
            'theme' => $generation->input['theme'] ?? null,
            'inputTokens' => $generation->input_tokens,
            'outputTokens' => $generation->output_tokens,
            'costUsd' => (float) $generation->cost_usd,
            'error' => $generation->error,
            'retryable' => $generation->status->isRetryable(),
            'quality' => $generation->quality_report,
            'createdAt' => $generation->created_at?->toIso8601String(),
            'recipe' => $recipe ? [
                'title' => $translation?->title,
                'editUrl' => route('account.recipes.edit', $recipe, absolute: false),
            ] : null,
        ];
    }
}

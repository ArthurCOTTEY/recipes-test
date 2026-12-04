<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiGenerationStatus;
use App\Enums\CommentStatus;
use App\Enums\RecipeStatus;
use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Models\User;
use App\Services\Ai\BudgetGuard;
use App\Services\Localization\Localizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Back-office overview: content workflow, translation coverage, community and AI spending.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Localizer $localizer, BudgetGuard $budget): Response
    {
        Gate::authorize('access-admin');

        $byStatus = Recipe::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        $published = (int) ($byStatus[RecipeStatus::Published->value] ?? 0);

        $coverage = RecipeTranslation::query()
            ->whereHas('parent', fn ($query) => $query->published())
            ->selectRaw('locale, count(*) as aggregate')
            ->groupBy('locale')
            ->toBase()
            ->pluck('aggregate', 'locale');

        $canManageAi = $request->user()?->can('manage-ai') ?? false;

        return Inertia::render('admin/dashboard', [
            'recipes' => collect(RecipeStatus::cases())
                ->mapWithKeys(fn (RecipeStatus $status): array => [$status->value => (int) ($byStatus[$status->value] ?? 0)]),
            'coverage' => collect($localizer->options())->map(fn (array $locale): array => [
                ...$locale,
                'count' => (int) ($coverage[$locale['code']] ?? 0),
                'total' => $published,
            ])->values(),
            'users' => [
                'total' => User::query()->count(),
                'lastWeek' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
                'banned' => User::query()->whereNotNull('banned_at')->count(),
            ],
            'community' => [
                'ratings' => Rating::query()->count(),
                'comments' => Comment::query()->count(),
                'hiddenComments' => Comment::query()->where('status', CommentStatus::Hidden)->count(),
            ],
            'ai' => $canManageAi ? [
                'budget' => $budget->usage(),
                'failedLastWeek' => AiGeneration::query()
                    ->where('status', AiGenerationStatus::Failed)
                    ->where('created_at', '>=', now()->subDays(7))
                    ->count(),
            ] : null,
        ]);
    }
}

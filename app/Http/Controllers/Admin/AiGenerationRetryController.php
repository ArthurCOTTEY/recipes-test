<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiGeneration;
use App\Services\Ai\AiRecipeAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Starts a new generation equivalent to a failed or skipped one. The original
 * row is kept untouched for the history and cost reports.
 */
class AiGenerationRetryController extends Controller
{
    public function __invoke(Request $request, AiGeneration $generation, AiRecipeAssistant $assistant): RedirectResponse
    {
        Gate::authorize('manage-ai');

        $generation->loadMissing(['subject', 'productionPlan']);
        $retry = $assistant->retry($generation, $request->user());

        Inertia::flash('toast', $retry
            ? ['type' => 'success', 'message' => __('ai.retry_queued')]
            : ['type' => 'error', 'message' => __('ai.retry_unavailable')]);

        return back();
    }
}

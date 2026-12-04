<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveAiProductionPlanRequest;
use App\Models\AiProductionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AiProductionPlanController extends Controller
{
    public function store(SaveAiProductionPlanRequest $request): RedirectResponse
    {
        Gate::authorize('manage-ai');

        AiProductionPlan::query()->create($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('ai.plans.saved')]);

        return to_route('admin.ai.index');
    }

    public function update(SaveAiProductionPlanRequest $request, AiProductionPlan $plan): RedirectResponse
    {
        Gate::authorize('manage-ai');

        $plan->update($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('ai.plans.saved')]);

        return to_route('admin.ai.index');
    }

    public function destroy(AiProductionPlan $plan): RedirectResponse
    {
        Gate::authorize('manage-ai');

        $plan->delete();

        return to_route('admin.ai.index');
    }
}

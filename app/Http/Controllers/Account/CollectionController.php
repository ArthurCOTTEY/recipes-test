<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCollectionRequest;
use App\Http\Resources\RecipeCardResource;
use App\Models\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The member's own collections.
 */
class CollectionController extends Controller
{
    public function index(Request $request): Response
    {
        $collections = $request->user()->collections()
            ->withCount('recipes')
            ->latest('updated_at')
            ->get()
            ->map(fn (Collection $collection): array => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'isPublic' => $collection->is_public,
                'recipesCount' => (int) $collection->getAttribute('recipes_count'),
            ]);

        return Inertia::render('account/collections/index', [
            'collections' => $collections,
        ]);
    }

    public function store(SaveCollectionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Collection::class);

        $collection = $request->user()->collections()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('collections.created')]);

        return $request->boolean('stay')
            ? back()
            : to_route('account.collections.show', $collection);
    }

    public function show(Collection $collection): Response
    {
        Gate::authorize('update', $collection);

        $recipes = $collection->recipes()->published()->withCardRelations(withFallback: true)->get();

        return Inertia::render('account/collections/show', [
            'collection' => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'isPublic' => $collection->is_public,
                'publicUrl' => $collection->is_public
                    ? route(app()->getLocale().'.cooks.collections.show', [
                        'username' => $collection->owner->username,
                        'slug' => $collection->slug,
                    ], false)
                    : null,
            ],
            'recipes' => RecipeCardResource::collection($recipes)->resolve(),
        ]);
    }

    public function update(SaveCollectionRequest $request, Collection $collection): RedirectResponse
    {
        Gate::authorize('update', $collection);

        $collection->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('collections.saved')]);

        return back();
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        Gate::authorize('delete', $collection);

        $collection->delete();

        return to_route('account.collections.index');
    }
}

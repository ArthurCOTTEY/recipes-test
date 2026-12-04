<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Member home: recipes recently published by followed cooks and a summary
 * of the member's activity.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $feed = Recipe::query()
            ->published()
            ->whereIn('user_id', $user->following()->select('users.id'))
            ->withCardRelations(withFallback: true)
            ->latest('published_at')
            ->limit(9)
            ->get();

        return Inertia::render('dashboard', [
            'feed' => RecipeCardResource::collection($feed)->resolve(),
            'stats' => [
                'recipes' => $user->recipes()->count(),
                'favorites' => $user->favoriteRecipes()->count(),
                'collections' => $user->collections()->count(),
                'following' => $user->following()->count(),
                'followers' => $user->followers()->count(),
            ],
            'profileUrl' => $user->username
                ? route(app()->getLocale().'.cooks.show', ['username' => $user->username], false)
                : null,
        ]);
    }
}

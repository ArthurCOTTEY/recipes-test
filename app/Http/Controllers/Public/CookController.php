<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecipeCardResource;
use App\Models\Collection;
use App\Models\User;
use App\Services\Localization\Localizer;
use App\Services\Seo\RecipeSchema;
use App\Services\Seo\SeoMeta;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public profile of a cook and their public collections.
 */
class CookController extends Controller
{
    public function __construct(private Localizer $localizer) {}

    public function show(Request $request, string $username, RecipeSchema $schema): Response
    {
        $cook = $this->findCook($username);
        $viewer = $request->user();

        $recipes = $cook->recipes()
            ->published()
            ->translatedIn()
            ->withCardRelations()
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $collections = $cook->collections()
            ->public()
            ->withCount(['recipes' => fn ($query) => $query->published()])
            ->latest('updated_at')
            ->get()
            ->filter(fn (Collection $collection): bool => (int) $collection->getAttribute('recipes_count') > 0)
            ->map(fn (Collection $collection): array => [
                'id' => $collection->id,
                'name' => $collection->name,
                'description' => $collection->description,
                'recipesCount' => (int) $collection->getAttribute('recipes_count'),
                'url' => $this->localizer->route('cooks.collections.show', ['username' => $cook->username, 'slug' => $collection->slug], absolute: false),
            ])->values()->all();

        $url = $this->localizer->route('cooks.show', ['username' => $cook->username]);
        $breadcrumbs = [
            ['name' => __('nav.home'), 'url' => $this->localizer->route('home')],
            ['name' => $cook->name, 'url' => $url],
        ];

        $seo = SeoMeta::make(
            __('cooks.seo.title', ['name' => $cook->name]),
            $cook->bio ?: __('cooks.seo.description', ['name' => $cook->name]),
            [
                [
                    '@type' => 'ProfilePage',
                    'mainEntity' => array_filter([
                        '@type' => 'Person',
                        'name' => $cook->name,
                        'alternateName' => $cook->username,
                        'description' => $cook->bio,
                        'url' => $url,
                    ]),
                ],
                $schema->breadcrumbs($breadcrumbs),
            ],
        );

        return Inertia::render('public/cooks/show', [
            'cook' => [
                'name' => $cook->name,
                'username' => $cook->username,
                'bio' => $cook->bio,
                'memberSince' => $cook->created_at?->toIso8601String(),
                'recipesCount' => $recipes->total(),
                'followersCount' => $cook->followers()->count(),
                'followingCount' => $cook->following()->count(),
            ],
            'viewer' => $viewer ? [
                'isSelf' => $viewer->is($cook),
                'isFollowing' => $viewer->following()->whereKey($cook->id)->exists(),
            ] : null,
            'recipes' => RecipeCardResource::collection($recipes),
            'collections' => $collections,
            'breadcrumbs' => $breadcrumbs,
            'seo' => $recipes->total() === 0 ? $seo->noindex() : $seo,
        ]);
    }

    public function collection(string $username, string $slug, RecipeSchema $schema): Response
    {
        $cook = $this->findCook($username);

        $collection = $cook->collections()->public()->where('slug', $slug)->firstOrFail();

        $recipes = $collection->recipes()->published()->translatedIn()->withCardRelations()->get();

        $breadcrumbs = [
            ['name' => __('nav.home'), 'url' => $this->localizer->route('home')],
            ['name' => $cook->name, 'url' => $this->localizer->route('cooks.show', ['username' => $cook->username])],
            ['name' => $collection->name, 'url' => $this->localizer->route('cooks.collections.show', ['username' => $cook->username, 'slug' => $collection->slug])],
        ];

        $seo = SeoMeta::make(
            __('collections.seo.title', ['name' => $collection->name, 'cook' => $cook->name]),
            $collection->description ?: __('collections.seo.description', ['name' => $collection->name, 'cook' => $cook->name]),
            [$schema->breadcrumbs($breadcrumbs)],
        );

        return Inertia::render('public/cooks/collection', [
            'collection' => [
                'name' => $collection->name,
                'description' => $collection->description,
            ],
            'cook' => [
                'name' => $cook->name,
                'url' => $this->localizer->route('cooks.show', ['username' => $cook->username], absolute: false),
            ],
            'recipes' => RecipeCardResource::collection($recipes)->resolve(),
            'breadcrumbs' => $breadcrumbs,
            'seo' => $recipes->isEmpty() ? $seo->noindex() : $seo,
        ]);
    }

    private function findCook(string $username): User
    {
        return User::query()
            ->where('username', $username)
            ->whereNull('banned_at')
            ->firstOrFail();
    }
}

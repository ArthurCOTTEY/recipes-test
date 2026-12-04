<?php

use App\Enums\RecipeStatus;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Recipe;
use App\Models\SlugRedirect;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Decodes the JSON-LD graphs a crawler receives in the server HTML.
 *
 * @return list<array<string, mixed>>
 */
function jsonLdGraphs(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

test('a published recipe is served in each locale with its own slug', function () {
    $recipe = Recipe::factory()->published()->translated()->withContent()->create();

    foreach (['fr' => 'recettes', 'en' => 'recipes', 'ru' => 'recepty'] as $locale => $segment) {
        $slug = $recipe->translation($locale)->slug;

        $this->get("/{$locale}/{$segment}/{$slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/recipes/show')
                ->where('recipe.title', $recipe->translation($locale)->title)
                ->has('recipe.ingredients', 3)
                ->has('recipe.steps', 3));
    }
});

test('unpublished recipes are not reachable', function (RecipeStatus $status, int $expectedStatus) {
    $recipe = Recipe::factory()->status($status)->translated(['fr'])->create();

    $this->get('/fr/recettes/'.$recipe->translation('fr')->slug)->assertStatus($expectedStatus);
})->with([
    [RecipeStatus::Draft, 404],
    [RecipeStatus::PendingReview, 404],
    [RecipeStatus::Rejected, 404],
    'archived recipes are gone' => [RecipeStatus::Archived, 410],
]);

test('a recipe is not reachable through another locale prefix', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();

    $this->get('/en/recipes/'.$recipe->translation('fr')->slug)->assertNotFound();
});

test('a former slug permanently redirects to the current one', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();

    SlugRedirect::create([
        'locale' => 'fr',
        'model_type' => 'recipe',
        'model_id' => $recipe->id,
        'old_slug' => 'ancien-titre',
    ]);

    $this->get('/fr/recettes/ancien-titre')
        ->assertStatus(301)
        ->assertRedirect(url('/fr/recettes/'.$recipe->translation('fr')->slug));
});

test('hreflang alternates only list existing translations', function () {
    $recipe = Recipe::factory()->published()->translated(['fr', 'de'])->create();

    $html = $this->get('/fr/recettes/'.$recipe->translation('fr')->slug)->assertOk()->getContent();

    expect($html)
        ->toContain('hreflang="fr" href="'.url('/fr/recettes/'.$recipe->translation('fr')->slug).'"')
        ->toContain('hreflang="de" href="'.url('/de/rezepte/'.$recipe->translation('de')->slug).'"')
        ->toContain('hreflang="x-default"');
    expect($html)->not->toContain('hreflang="en"');
});

test('recipe json-ld exposes a valid recipe without invented ratings', function () {
    $category = Category::factory()->translated()->create();
    $recipe = Recipe::factory()->published()->translated()->withContent(ingredients: 2, steps: 4)->create([
        'category_id' => $category->id,
        'prep_minutes' => 20,
        'cook_minutes' => 75,
        'ratings_count' => 0,
    ]);

    $graphs = jsonLdGraphs($this->get('/en/recipes/'.$recipe->translation('en')->slug)->getContent());
    $schema = collect($graphs)->firstWhere('@type', 'Recipe');

    expect($schema)
        ->name->toBe($recipe->translation('en')->title)
        ->prepTime->toBe('PT20M')
        ->cookTime->toBe('PT1H15M')
        ->totalTime->toBe('PT1H35M')
        ->recipeCategory->toBe($category->translation('en')->name)
        ->recipeIngredient->toHaveCount(2)
        ->recipeInstructions->toHaveCount(4)
        ->not->toHaveKey('aggregateRating')
        ->not->toHaveKey('nutrition');

    $breadcrumbs = collect($graphs)->firstWhere('@type', 'BreadcrumbList');
    expect($breadcrumbs['itemListElement'])->toHaveCount(4);
});

test('aggregate rating is only exposed when real ratings exist', function () {
    $recipe = Recipe::factory()->published()->translated(['en'])->create([
        'ratings_count' => 3,
        'rating_avg' => 4.33,
    ]);

    $schema = collect(jsonLdGraphs($this->get('/en/recipes/'.$recipe->translation('en')->slug)->getContent()))
        ->firstWhere('@type', 'Recipe');

    expect($schema['aggregateRating'])->toMatchArray(['ratingValue' => 4.33, 'ratingCount' => 3]);
});

test('translated ingredient lines keep the same quantities and units', function () {
    $recipe = Recipe::factory()->published()->translated()->withContent(ingredients: 1, steps: 1)->create();
    $recipe->ingredients()->first()->update(['quantity' => 250, 'unit' => Unit::Gram]);

    foreach (['fr' => 'recettes', 'de' => 'rezepte', 'ru' => 'recepty'] as $locale => $segment) {
        $this->get("/{$locale}/{$segment}/".$recipe->translation($locale)->slug)
            ->assertInertia(fn (Assert $page) => $page
                ->where('recipe.ingredients.0.quantity', 250)
                ->where('recipe.ingredients.0.unitForms.other', $locale === 'ru' ? 'г' : 'g'));
    }
});

test('the recipe index lists published recipes in the current locale only', function () {
    Recipe::factory()->count(2)->published()->translated(['en'])->create();
    Recipe::factory()->published()->translated(['fr'])->create();
    Recipe::factory()->status(RecipeStatus::Draft)->translated(['en'])->create();

    $this->get('/en/recipes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/recipes/index')
            ->has('recipes.data', 2));
});

test('the recipe index is paginated with a self-referencing canonical', function () {
    Recipe::factory()->count(13)->published()->translated(['en'])->create();

    $html = $this->get('/en/recipes?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recipes.data', 1))
        ->getContent();

    expect($html)->toContain('<link rel="canonical" href="'.url('/en/recipes?page=2').'">');
});

test('a category page lists its published recipes', function () {
    $category = Category::factory()->translated()->create();
    Recipe::factory()->count(2)->published()->translated(['es'])->create(['category_id' => $category->id]);
    Recipe::factory()->published()->translated(['es'])->create();

    $this->get('/es/categorias/'.$category->translation('es')->slug)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/categories/show')
            ->where('category.name', $category->translation('es')->name)
            ->has('recipes.data', 2));

    $this->get('/es/categorias')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.0.recipesCount', 2));
});

test('an unknown category returns 404', function () {
    $this->get('/fr/categories/inconnue')->assertNotFound();
});

test('the home page features the latest published recipes of the locale', function () {
    Recipe::factory()->count(7)->published()->translated(['de'])->create();
    Recipe::factory()->published()->translated(['fr'])->create();

    $this->get('/de')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/home')
            ->has('latestRecipes', 6));
});

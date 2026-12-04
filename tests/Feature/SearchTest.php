<?php

use App\Enums\Difficulty;
use App\Models\Category;
use App\Models\Recipe;
use Inertia\Testing\AssertableInertia as Assert;

function titledRecipe(string $title, array $attributes = []): Recipe
{
    $recipe = Recipe::factory()->published()->translated(['fr'])->create($attributes);
    $recipe->translations()->update(['title' => $title]);

    return $recipe;
}

test('the search page lists published recipes of the locale', function () {
    titledRecipe('Gratin dauphinois');
    Recipe::factory()->translated(['fr'])->create();
    Recipe::factory()->published()->translated(['en'])->create();

    $this->get('/fr/recherche')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/search')
            ->has('recipes.data', 1)
            ->where('seo.robots', 'index, follow, max-image-preview:large'));
});

test('recipes are found by words of their title, case and accents ignored', function () {
    titledRecipe('Tarte aux pommes caramélisées');
    titledRecipe('Soupe de potiron');

    $this->get('/fr/recherche?q=TARTE+caramelisees')
        ->assertInertia(fn (Assert $page) => $page
            ->has('recipes.data', 1)
            ->where('recipes.data.0.title', 'Tarte aux pommes caramélisées')
            ->where('filters.sort', 'relevance')
            ->where('seo.robots', 'noindex, follow'));
});

test('recipes are found by ingredient name', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->withContent(3, 3)->create();
    $ingredient = $recipe->ingredients()->with('ingredient.translations')->first()->ingredient->translation('fr');
    titledRecipe('Autre recette');

    $this->get('/fr/recherche?q='.urlencode($ingredient->name))
        ->assertInertia(fn (Assert $page) => $page->where('recipes.data.0.id', $recipe->id));
});

test('filters narrow the results', function () {
    $category = Category::factory()->translated(['fr'])->create();
    $slug = $category->translation('fr')->slug;
    $quick = titledRecipe('Salade express', ['category_id' => $category->id, 'difficulty' => Difficulty::Easy, 'prep_minutes' => 10, 'cook_minutes' => 0, 'rest_minutes' => 0]);
    titledRecipe('Salade lente', ['category_id' => $category->id, 'difficulty' => Difficulty::Easy, 'prep_minutes' => 60, 'cook_minutes' => 30, 'rest_minutes' => 0]);
    titledRecipe('Salade difficile', ['category_id' => $category->id, 'difficulty' => Difficulty::Hard, 'prep_minutes' => 10, 'cook_minutes' => 0, 'rest_minutes' => 0]);
    titledRecipe('Salade ailleurs', ['difficulty' => Difficulty::Easy, 'prep_minutes' => 10, 'cook_minutes' => 0, 'rest_minutes' => 0]);

    $this->get("/fr/recherche?category={$slug}&difficulty=easy&time=30")
        ->assertInertia(fn (Assert $page) => $page
            ->has('recipes.data', 1)
            ->where('recipes.data.0.id', $quick->id)
            ->where('filters.time', 30));
});

test('invalid parameters are ignored instead of failing', function () {
    titledRecipe('Gratin');

    $this->get('/fr/recherche?difficulty=impossible&time=7&sort=random&q='.str_repeat('a', 300))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.difficulty', null)
            ->where('filters.time', null)
            ->where('filters.q', ''));
});

test('search operators and wildcards are neutralised', function () {
    titledRecipe('Gratin');

    $this->get('/fr/recherche?q='.urlencode('+(" %_ *@~<>'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('recipes.data', 1));
});

test('the canonical URL of search results has no parameters', function () {
    $this->get('/en/search?q=soup&page=2')
        ->assertInertia(fn (Assert $page) => $page->where('seo.canonical', url('/en/search')));
});

test('search is rate limited', function () {
    foreach (range(1, 60) as $attempt) {
        $this->get('/fr/recherche')->assertOk();
    }

    $this->get('/fr/recherche')->assertTooManyRequests();
});

test('the home page declares the site search action', function () {
    $html = $this->get('/fr')->getContent();

    expect($html)->toContain('SearchAction')->toContain('/fr/recherche?q={search_term_string}');
});

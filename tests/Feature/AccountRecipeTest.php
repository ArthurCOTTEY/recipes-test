<?php

use App\Enums\RecipeStatus;
use App\Models\Ingredient;
use App\Models\Recipe;
use App\Models\SlugRedirect;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function recipePayload(array $overrides = []): array
{
    $ingredient = Ingredient::factory()->translated()->create();

    return array_replace([
        'locale' => 'fr',
        'title' => 'Tarte aux pommes de grand-mère',
        'summary' => 'Une pâte brisée croustillante et des pommes fondantes.',
        'intro' => null,
        'tips' => null,
        'category_id' => null,
        'difficulty' => 'easy',
        'prep_minutes' => 20,
        'cook_minutes' => 35,
        'rest_minutes' => 0,
        'servings' => 6,
        'tags' => [],
        'ingredients' => [
            ['id' => null, 'ingredient_id' => $ingredient->id, 'quantity' => 4, 'unit' => 'piece', 'note' => 'bien mûres', 'is_optional' => false],
        ],
        'steps' => [
            ['id' => null, 'instruction' => 'Épluchez et coupez les pommes.', 'duration_minutes' => 10],
            ['id' => null, 'instruction' => 'Enfournez 35 minutes à 180 °C.', 'duration_minutes' => 35],
        ],
    ], $overrides);
}

test('guests cannot reach the recipe editor', function () {
    $this->get(route('account.recipes.index'))->assertRedirect(route('login'));
    $this->post(route('account.recipes.store'), recipePayload())->assertRedirect(route('login'));
});

test('a member creates a draft written in one locale', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('account.recipes.store'), recipePayload());

    $recipe = Recipe::query()->sole();
    $response->assertRedirect(route('account.recipes.edit', ['recipe' => $recipe, 'locale' => 'fr']));

    expect($recipe)
        ->user_id->toBe($user->id)
        ->status->toBe(RecipeStatus::Draft)
        ->original_locale->toBe('fr')
        ->servings->toBe(6);
    expect($recipe->translations)->toHaveCount(1);
    expect($recipe->translation('fr'))
        ->title->toBe('Tarte aux pommes de grand-mère')
        ->slug->toBe('tarte-aux-pommes-de-grand-mere');
    expect($recipe->ingredients()->sole())->quantity->toBe('4.000');
    expect($recipe->ingredients()->sole()->translation('fr')->note)->toBe('bien mûres');
    expect($recipe->steps()->pluck('position')->all())->toBe([1, 2]);

    $this->get('/fr/recettes/tarte-aux-pommes-de-grand-mere')->assertNotFound();
});

test('the recipe content is validated', function (array $overrides, string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.store'), recipePayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Recipe::query()->count())->toBe(0);
})->with([
    'no ingredients' => [['ingredients' => []], 'ingredients'],
    'no steps' => [['steps' => []], 'steps'],
    'unknown unit' => [['ingredients' => [['ingredient_id' => 1, 'unit' => 'bucket']]], 'ingredients.0.unit'],
    'unknown ingredient' => [['ingredients' => [['ingredient_id' => 999999]]], 'ingredients.0.ingredient_id'],
    'negative quantity' => [['ingredients' => [['ingredient_id' => 1, 'quantity' => -2]]], 'ingredients.0.quantity'],
    'unsupported locale' => [['locale' => 'it'], 'locale'],
    'missing title' => [['title' => ''], 'title'],
]);

test('translating a recipe keeps the shared quantities and the other languages', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('account.recipes.store'), recipePayload());
    $recipe = Recipe::query()->sole();
    $line = $recipe->ingredients()->sole();
    $steps = $recipe->steps()->get();

    $this->put(route('account.recipes.update', $recipe), recipePayload([
        'locale' => 'en',
        'title' => "Grandma's apple tart",
        'summary' => 'Crisp shortcrust pastry and melting apples.',
        'ingredients' => [
            ['id' => $line->id, 'ingredient_id' => $line->ingredient_id, 'quantity' => 4, 'unit' => 'piece', 'note' => 'very ripe', 'is_optional' => false],
        ],
        'steps' => [
            ['id' => $steps[0]->id, 'instruction' => 'Peel and cut the apples.', 'duration_minutes' => 10],
            ['id' => $steps[1]->id, 'instruction' => 'Bake for 35 minutes at 180 °C.', 'duration_minutes' => 35],
        ],
    ]))->assertRedirect(route('account.recipes.edit', ['recipe' => $recipe, 'locale' => 'en']));

    $recipe->refresh();

    expect($recipe->translations()->pluck('locale')->sort()->values()->all())->toBe(['en', 'fr']);
    expect($recipe->translation('fr')->title)->toBe('Tarte aux pommes de grand-mère');
    expect($recipe->ingredients()->sole())
        ->id->toBe($line->id)
        ->quantity->toBe('4.000');
    expect($line->translations()->pluck('note', 'locale')->all())->toMatchArray(['fr' => 'bien mûres', 'en' => 'very ripe']);
    expect($steps[0]->translations()->count())->toBe(2);
});

test('removed lines are deleted and lines of another recipe cannot be taken over', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post(route('account.recipes.store'), recipePayload());
    $recipe = Recipe::query()->sole();

    $foreign = Recipe::factory()->translated(['fr'])->withContent(ingredients: 1, steps: 1)->create();
    $foreignLine = $foreign->ingredients()->sole();

    $this->put(route('account.recipes.update', $recipe), recipePayload([
        'ingredients' => [
            ['id' => $foreignLine->id, 'ingredient_id' => $foreignLine->ingredient_id, 'quantity' => 1, 'unit' => null],
        ],
        'steps' => [['id' => null, 'instruction' => 'Une seule étape.']],
    ]))->assertRedirect();

    expect($recipe->ingredients()->count())->toBe(1)
        ->and($recipe->ingredients()->sole()->id)->not->toBe($foreignLine->id)
        ->and($recipe->steps()->count())->toBe(1)
        ->and($foreignLine->fresh()->recipe_id)->toBe($foreign->id);
});

test('only the author may edit a draft and nobody else sees it', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('account.recipes.edit', $recipe))->assertForbidden();
    $this->actingAs($stranger)->put(route('account.recipes.update', $recipe), recipePayload())->assertForbidden();
    $this->actingAs($stranger)->get(route('account.recipes.preview', $recipe))->assertForbidden();
    $this->actingAs($stranger)->delete(route('account.recipes.destroy', $recipe))->assertForbidden();

    $this->actingAs($recipe->author)->get(route('account.recipes.edit', $recipe))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('account/recipes/edit')
            ->where('form.title', $recipe->translation('fr')->title)
            ->has('options.ingredients'));
});

test('a submitted recipe is locked for its author until reviewed', function () {
    $recipe = Recipe::factory()->translated(['fr'])->withContent()->create();

    $this->actingAs($recipe->author)->post(route('account.recipes.submit', $recipe))
        ->assertRedirect(route('account.recipes.index'));

    expect($recipe->fresh()->status)->toBe(RecipeStatus::PendingReview);

    $this->post(route('account.recipes.submit', $recipe))->assertForbidden();
    $this->get(route('account.recipes.edit', $recipe))->assertForbidden();
    $this->get(route('account.recipes.preview', $recipe))->assertOk();
});

test('banned members cannot write recipes', function () {
    $this->actingAs(User::factory()->banned()->create())
        ->post(route('account.recipes.store'), recipePayload())
        ->assertForbidden();
});

test('authors can delete unpublished recipes but not published ones', function () {
    $draft = Recipe::factory()->translated(['fr'])->create();
    $published = Recipe::factory()->published()->translated(['fr'])->create(['user_id' => $draft->user_id]);

    $this->actingAs($draft->author)->delete(route('account.recipes.destroy', $draft))
        ->assertRedirect(route('account.recipes.index'));
    $this->delete(route('account.recipes.destroy', $published))->assertForbidden();

    expect($draft->fresh()->trashed())->toBeTrue();
});

test('renaming a published recipe keeps its former url as a 301', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->withContent(ingredients: 1, steps: 1)->create();
    $formerSlug = $recipe->translation('fr')->slug;
    $editor = User::factory()->editor()->create();
    $line = $recipe->ingredients()->sole();

    $this->actingAs($editor)->put(route('account.recipes.update', $recipe), recipePayload([
        'title' => 'Un tout nouveau titre',
        'ingredients' => [['id' => $line->id, 'ingredient_id' => $line->ingredient_id, 'quantity' => 2, 'unit' => 'g']],
        'steps' => [['id' => $recipe->steps()->sole()->id, 'instruction' => 'Mélangez.']],
    ]))->assertRedirect();

    expect($recipe->translation('fr')->fresh()->slug)->toBe('un-tout-nouveau-titre');
    expect(SlugRedirect::query()->where('old_slug', $formerSlug)->value('model_id'))->toBe($recipe->id);

    $this->get("/fr/recettes/{$formerSlug}")
        ->assertStatus(301)
        ->assertRedirect(url('/fr/recettes/un-tout-nouveau-titre'));
});

test('the account list only shows the member own recipes', function () {
    $user = User::factory()->create();
    Recipe::factory()->count(2)->translated(['fr'])->create(['user_id' => $user->id]);
    Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($user)->get(route('account.recipes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('account/recipes/index')
            ->has('recipes.data', 2)
            ->where('recipes.data.0.can.submit', true));
});

test('the preview is never indexed', function () {
    $recipe = Recipe::factory()->translated(['fr'])->withContent()->create();

    $html = $this->actingAs($recipe->author)->get(route('account.recipes.preview', $recipe))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/recipes/show')
            ->where('preview.status', 'draft'))
        ->getContent();

    expect($html)->toContain('<meta name="robots" content="noindex');
});

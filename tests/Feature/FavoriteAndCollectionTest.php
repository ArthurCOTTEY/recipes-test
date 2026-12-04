<?php

use App\Enums\RecipeStatus;
use App\Models\Collection;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('members add and remove favorites', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    $member = User::factory()->create();

    $this->actingAs($member)->post(route('account.recipes.favorite.store', $recipe))->assertRedirect();
    $this->post(route('account.recipes.favorite.store', $recipe))->assertRedirect();

    expect($recipe->fresh()->favorites_count)->toBe(1);

    $this->get(route('account.favorites.index'))
        ->assertInertia(fn (Assert $page) => $page->component('account/favorites')->has('recipes.data', 1));

    $this->delete(route('account.recipes.favorite.destroy', $recipe))->assertRedirect();

    expect($recipe->fresh()->favorites_count)->toBe(0);
});

test('unpublished recipes cannot be favorited', function () {
    $recipe = Recipe::factory()->status(RecipeStatus::Draft)->create();

    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.favorite.store', $recipe))
        ->assertForbidden();
});

test('members create collections and fill them', function () {
    $member = User::factory()->create();
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();

    $this->actingAs($member)
        ->post(route('account.collections.store'), ['name' => 'Repas du dimanche', 'is_public' => false])
        ->assertRedirect();

    $collection = $member->collections()->sole();
    expect($collection->slug)->toBe('repas-du-dimanche');

    $this->post(route('account.collections.recipes.store', [$collection, $recipe]))->assertRedirect();
    $this->post(route('account.collections.recipes.store', [$collection, $recipe]))->assertRedirect();

    $this->get(route('account.collections.show', $collection))
        ->assertInertia(fn (Assert $page) => $page->component('account/collections/show')->has('recipes', 1));

    $this->delete(route('account.collections.recipes.destroy', [$collection, $recipe]))->assertRedirect();
    expect($collection->recipes()->count())->toBe(0);

    $this->delete(route('account.collections.destroy', $collection))->assertRedirect(route('account.collections.index'));
    expect(Collection::query()->count())->toBe(0);
});

test('collections belong to their owner', function () {
    $collection = Collection::factory()->create();
    $recipe = Recipe::factory()->published()->create();

    $this->actingAs(User::factory()->create());

    $this->get(route('account.collections.show', $collection))->assertForbidden();
    $this->put(route('account.collections.update', $collection), ['name' => 'Piraté'])->assertForbidden();
    $this->post(route('account.collections.recipes.store', [$collection, $recipe]))->assertForbidden();
    $this->delete(route('account.collections.destroy', $collection))->assertForbidden();
});

test('only public collections have a public page', function () {
    $owner = User::factory()->create();
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    $public = Collection::factory()->public()->for($owner, 'owner')->create(['name' => 'Desserts']);
    $private = Collection::factory()->for($owner, 'owner')->create(['name' => 'Secret']);
    $public->recipes()->attach($recipe, ['position' => 1]);
    $private->recipes()->attach($recipe, ['position' => 1]);

    $this->get("/fr/chefs/{$owner->username}/collections/{$public->slug}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('public/cooks/collection')->has('recipes', 1));

    $this->get("/fr/chefs/{$owner->username}/collections/{$private->slug}")->assertNotFound();
});

test('favorites untranslated in the member language link to an existing translation', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    $member = User::factory()->create(['locale' => 'de']);
    $member->favoriteRecipes()->attach($recipe);

    $this->actingAs($member)
        ->get(route('account.favorites.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('recipes.data.0.title', $recipe->translation('fr')->title)
            ->where('recipes.data.0.url', '/fr/recettes/'.$recipe->translation('fr')->slug));
});

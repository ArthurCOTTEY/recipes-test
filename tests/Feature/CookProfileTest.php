<?php

use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the cook profile lists published recipes and is indexable', function () {
    $cook = User::factory()->create(['name' => 'Camille']);
    Recipe::factory()->count(2)->published()->translated(['fr'])->for($cook, 'author')->create();
    Recipe::factory()->translated(['fr'])->for($cook, 'author')->create();

    $html = $this->get("/fr/chefs/{$cook->username}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/cooks/show')
            ->where('cook.name', 'Camille')
            ->where('cook.recipesCount', 2)
            ->has('recipes.data', 2))
        ->getContent();

    expect($html)->toContain('ProfilePage')->not->toContain('content="noindex');
});

test('a profile without recipes is not indexed', function () {
    $cook = User::factory()->create();

    expect($this->get("/fr/chefs/{$cook->username}")->assertOk()->getContent())
        ->toContain('<meta name="robots" content="noindex');
});

test('banned cooks have no public profile', function () {
    $cook = User::factory()->banned()->create();

    $this->get("/fr/chefs/{$cook->username}")->assertNotFound();
});

test('members follow cooks and see their recipes on the dashboard', function () {
    $cook = User::factory()->create();
    $member = User::factory()->create();
    Recipe::factory()->published()->translated(['fr'])->for($cook, 'author')->create();
    Recipe::factory()->published()->translated(['fr'])->create();

    $this->actingAs($member)->post(route('account.cooks.follow.store', $cook))->assertRedirect();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('feed', 1)
            ->where('stats.following', 1));

    $this->get("/fr/chefs/{$cook->username}")
        ->assertInertia(fn (Assert $page) => $page
            ->where('cook.followersCount', 1)
            ->where('viewer.isFollowing', true));

    $this->delete(route('account.cooks.follow.destroy', $cook))->assertRedirect();
    expect($member->following()->count())->toBe(0);
});

test('members cannot follow themselves or banned cooks', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->post(route('account.cooks.follow.store', $member))->assertForbidden();
    $this->post(route('account.cooks.follow.store', User::factory()->banned()->create()))->assertForbidden();
});

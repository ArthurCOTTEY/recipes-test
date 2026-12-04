<?php

use App\Enums\RecipeStatus;
use App\Events\RecipePublished;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

test('members cannot reach the moderation queue', function () {
    $recipe = Recipe::factory()->status(RecipeStatus::PendingReview)->translated(['fr'])->create();
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('admin.recipes.review'))->assertForbidden();
    $this->actingAs($member)->post(route('admin.recipes.publish', $recipe))->assertForbidden();
});

test('moderators see submitted recipes only', function () {
    Recipe::factory()->count(2)->status(RecipeStatus::PendingReview)->translated(['fr'])->create();
    Recipe::factory()->translated(['fr'])->create();

    $this->actingAs(User::factory()->moderator()->create())
        ->get(route('admin.recipes.review'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/recipes/review')
            ->has('recipes.data', 2));
});

test('publishing makes the recipe public', function () {
    Event::fake([RecipePublished::class]);
    $recipe = Recipe::factory()->status(RecipeStatus::PendingReview)->translated(['fr'])->withContent()->create();

    $this->actingAs(User::factory()->moderator()->create())
        ->post(route('admin.recipes.publish', $recipe))
        ->assertRedirect(route('admin.recipes.review'));

    $recipe->refresh();
    expect($recipe->status)->toBe(RecipeStatus::Published)
        ->and($recipe->published_at)->not->toBeNull();
    Event::assertDispatched(RecipePublished::class, fn (RecipePublished $event) => $event->recipe->is($recipe));

    $this->get('/fr/recettes/'.$recipe->translation('fr')->slug)->assertOk();
});

test('rejecting requires a reason and lets the author edit again', function () {
    $recipe = Recipe::factory()->status(RecipeStatus::PendingReview)->translated(['fr'])->create();
    $moderator = User::factory()->moderator()->create();

    $this->actingAs($moderator)->post(route('admin.recipes.reject', $recipe), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->post(route('admin.recipes.reject', $recipe), ['reason' => 'Les temps de cuisson manquent.'])
        ->assertRedirect(route('admin.recipes.review'));

    expect($recipe->fresh())
        ->status->toBe(RecipeStatus::Rejected)
        ->rejection_reason->toBe('Les temps de cuisson manquent.');

    $this->actingAs($recipe->author)->get(route('account.recipes.edit', $recipe))->assertOk();
});

test('only submitted recipes can be reviewed', function () {
    $draft = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs(User::factory()->editor()->create())
        ->post(route('admin.recipes.publish', $draft))
        ->assertForbidden();
});

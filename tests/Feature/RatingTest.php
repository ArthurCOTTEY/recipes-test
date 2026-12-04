<?php

use App\Enums\RecipeStatus;
use App\Models\Rating;
use App\Models\Recipe;
use App\Models\User;

test('members rate a published recipe and the average is recomputed', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    Rating::factory()->for($recipe)->create(['value' => 2]);
    $member = User::factory()->create();

    $this->actingAs($member)
        ->put(route('account.recipes.rating.store', $recipe), ['value' => 5])
        ->assertRedirect();

    expect($recipe->fresh())
        ->ratings_count->toBe(2)
        ->rating_avg->toEqual(3.5);

    $this->put(route('account.recipes.rating.store', $recipe), ['value' => 4]);

    expect($recipe->ratings()->where('user_id', $member->id)->value('value'))->toBe(4)
        ->and($recipe->fresh()->ratings_count)->toBe(2);
});

test('a rating can be withdrawn', function () {
    $member = User::factory()->create();
    $rating = Rating::factory()->for($member)->create(['value' => 5]);

    $this->actingAs($member)->delete(route('account.recipes.rating.destroy', $rating->recipe))->assertRedirect();

    expect($rating->recipe->fresh()->ratings_count)->toBe(0);
});

test('ratings are between one and five', function (mixed $value) {
    $recipe = Recipe::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('account.recipes.rating.store', $recipe), ['value' => $value])
        ->assertSessionHasErrors('value');

    expect($recipe->ratings()->count())->toBe(0);
})->with([0, 6, 'abc', null]);

test('authors cannot rate their own recipe', function () {
    $recipe = Recipe::factory()->published()->create();

    $this->actingAs($recipe->author)
        ->put(route('account.recipes.rating.store', $recipe), ['value' => 5])
        ->assertForbidden();
});

test('unpublished recipes cannot be rated', function () {
    $recipe = Recipe::factory()->status(RecipeStatus::PendingReview)->create();

    $this->actingAs(User::factory()->create())
        ->put(route('account.recipes.rating.store', $recipe), ['value' => 5])
        ->assertForbidden();
});

test('banned members cannot rate', function () {
    $recipe = Recipe::factory()->published()->create();

    $this->actingAs(User::factory()->banned()->create())
        ->put(route('account.recipes.rating.store', $recipe), ['value' => 5])
        ->assertForbidden();
});

test('guests are sent to the login page', function () {
    $recipe = Recipe::factory()->published()->create();

    $this->put(route('account.recipes.rating.store', $recipe), ['value' => 5])->assertRedirect(route('login'));
});

<?php

use App\Enums\CommentStatus;
use App\Enums\RecipeStatus;
use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function recipeUrl(Recipe $recipe): string
{
    return '/fr/recettes/'.$recipe->translation('fr')->slug;
}

test('members comment and reply on a published recipe', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    $member = User::factory()->create();

    $this->actingAs($member)
        ->post(route('account.recipes.comments.store', $recipe), ['body' => '  Excellente recette !  ', 'locale' => 'fr'])
        ->assertRedirect();

    $comment = $recipe->comments()->sole();
    expect($comment->body)->toBe('Excellente recette !')
        ->and($recipe->fresh()->comments_count)->toBe(1);

    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.comments.store', $recipe), ['body' => 'Merci !', 'locale' => 'fr', 'parent_id' => $comment->id])
        ->assertRedirect();

    $this->get(recipeUrl($recipe))
        ->assertInertia(fn (Assert $page) => $page
            ->has('comments', 1)
            ->where('comments.0.body', 'Excellente recette !')
            ->where('comments.0.replies.0.body', 'Merci !'));
});

test('replies to a reply are attached to the top-level comment', function () {
    $comment = Comment::factory()->create();
    $reply = Comment::factory()->for($comment->recipe)->create(['parent_id' => $comment->id]);

    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.comments.store', $comment->recipe), ['body' => 'Moi aussi', 'locale' => 'fr', 'parent_id' => $reply->id])
        ->assertRedirect();

    expect(Comment::query()->latest('id')->first()->parent_id)->toBe($comment->id);
});

test('a reply must target a visible comment of the same recipe', function () {
    $recipe = Recipe::factory()->published()->create();
    $elsewhere = Comment::factory()->create();
    $hidden = Comment::factory()->hidden()->for($recipe)->create();

    $this->actingAs(User::factory()->create());

    foreach ([$elsewhere, $hidden] as $parent) {
        $this->post(route('account.recipes.comments.store', $recipe), ['body' => 'Réponse', 'locale' => 'fr', 'parent_id' => $parent->id])
            ->assertSessionHasErrors('parent_id');
    }
});

test('comments are validated', function (array $payload, string $field) {
    $recipe = Recipe::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.comments.store', $recipe), [...['body' => 'Très bon', 'locale' => 'fr'], ...$payload])
        ->assertSessionHasErrors($field);
})->with([
    'empty body' => [['body' => ''], 'body'],
    'too long' => [['body' => str_repeat('a', 2001)], 'body'],
    'unknown locale' => [['locale' => 'it'], 'locale'],
]);

test('unpublished recipes and banned members cannot receive comments', function () {
    $draft = Recipe::factory()->status(RecipeStatus::Draft)->create();
    $published = Recipe::factory()->published()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('account.recipes.comments.store', $draft), ['body' => 'Bonjour', 'locale' => 'fr'])
        ->assertForbidden();

    $this->actingAs(User::factory()->banned()->create())
        ->post(route('account.recipes.comments.store', $published), ['body' => 'Bonjour', 'locale' => 'fr'])
        ->assertForbidden();
});

test('commenting is rate limited', function () {
    $recipe = Recipe::factory()->published()->create();
    $this->actingAs(User::factory()->create());

    foreach (range(1, 5) as $attempt) {
        $this->post(route('account.recipes.comments.store', $recipe), ['body' => "Commentaire $attempt", 'locale' => 'fr'])->assertRedirect();
    }

    $this->post(route('account.recipes.comments.store', $recipe), ['body' => 'Encore un', 'locale' => 'fr'])->assertTooManyRequests();
});

test('comments are rendered as plain text', function () {
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();
    Comment::factory()->for($recipe)->create(['body' => '<script>alert("x")</script>']);

    expect($this->get(recipeUrl($recipe))->assertOk()->getContent())->not->toContain('<script>alert');
});

test('authors delete their comments but not those of others', function () {
    $comment = Comment::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('account.comments.destroy', $comment))->assertForbidden();
    $this->actingAs($comment->author)->delete(route('account.comments.destroy', $comment))->assertRedirect();

    expect($comment->fresh()->trashed())->toBeTrue()
        ->and($comment->recipe->fresh()->comments_count)->toBe(0);
});

test('moderators hide and restore comments', function () {
    $comment = Comment::factory()->for(Recipe::factory()->published()->translated(['fr']))->create();
    $moderator = User::factory()->moderator()->create();

    $this->actingAs(User::factory()->create())
        ->patch(route('admin.comments.update', $comment), ['status' => 'hidden'])
        ->assertForbidden();

    $this->actingAs($moderator)
        ->get(route('admin.comments.index', ['status' => 'visible']))
        ->assertInertia(fn (Assert $page) => $page->component('admin/comments/index')->has('comments.data', 1));

    $this->patch(route('admin.comments.update', $comment), ['status' => 'hidden'])->assertRedirect();
    expect($comment->fresh()->status)->toBe(CommentStatus::Hidden);

    $this->get(recipeUrl($comment->recipe))
        ->assertInertia(fn (Assert $page) => $page->has('comments', 0));

    $this->patch(route('admin.comments.update', $comment), ['status' => 'visible']);
    expect($comment->fresh()->status)->toBe(CommentStatus::Visible);
});

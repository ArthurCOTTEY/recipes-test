<?php

use App\Enums\RecipeStatus;
use App\Enums\UserRole;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('members cannot reach the back-office', function () {
    $member = User::factory()->create();

    $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.users.index'))->assertForbidden();
});

test('the dashboard summarizes content, translations and community', function () {
    Recipe::factory()->published()->translated(['fr', 'en'])->count(2)->create();
    Recipe::factory()->status(RecipeStatus::PendingReview)->translated(['fr'])->create();
    User::factory()->banned()->create();

    $this->actingAs(User::factory()->moderator()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('recipes.published', 2)
            ->where('recipes.pending_review', 1)
            ->where('coverage.0.code', 'fr')
            ->where('coverage.0.count', 2)
            ->where('coverage.2.count', 0)
            ->where('users.banned', 1)
            ->where('ai', null));

    $this->actingAs(User::factory()->editor()->create())
        ->get(route('admin.dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('ai.budget.month'));
});

test('moderators list members without seeing their email', function () {
    User::factory()->create(['name' => 'Camille Durand', 'email' => 'camille@example.test']);
    User::factory()->create(['name' => 'Bruno']);

    $this->actingAs(User::factory()->moderator()->create())
        ->get(route('admin.users.index', ['q' => 'Camille']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/index')
            ->has('users.data', 1)
            ->where('users.data.0.email', null)
            ->where('users.data.0.can.ban', true)
            ->where('users.data.0.can.changeRole', false));

    $this->actingAs(User::factory()->moderator()->create())
        ->get(route('admin.users.index', ['q' => 'camille@example']))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
});

test('admins change roles but never their own', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $member), ['role' => 'editor'])
        ->assertRedirect();

    expect($member->refresh()->role)->toBe(UserRole::Editor);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $admin), ['role' => 'member'])
        ->assertForbidden();

    $this->actingAs(User::factory()->moderator()->create())
        ->patch(route('admin.users.update', $member), ['role' => 'admin'])
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $member), ['role' => 'owner'])
        ->assertSessionHasErrors('role');

    expect($member->refresh()->role)->toBe(UserRole::Editor);
});

test('bans follow the role hierarchy', function () {
    $moderator = User::factory()->moderator()->create();
    $member = User::factory()->create();
    $editor = User::factory()->editor()->create();

    $this->actingAs($moderator)
        ->patch(route('admin.users.update', $member), ['banned' => true])
        ->assertRedirect();

    expect($member->refresh()->isBanned())->toBeTrue();

    $this->actingAs($moderator)->patch(route('admin.users.update', $editor), ['banned' => true])->assertForbidden();
    $this->actingAs($moderator)->patch(route('admin.users.update', $moderator), ['banned' => true])->assertForbidden();

    $this->actingAs($moderator)->patch(route('admin.users.update', $member), ['banned' => false]);

    expect($member->refresh()->isBanned())->toBeFalse();
});

test('a banned member can no longer comment or rate', function () {
    $banned = User::factory()->banned()->create();
    $recipe = Recipe::factory()->published()->translated(['fr'])->create();

    $this->actingAs($banned)
        ->post(route('account.recipes.comments.store', $recipe), ['body' => 'Bonjour à tous', 'locale' => 'fr'])
        ->assertForbidden();

    $this->actingAs($banned)
        ->put(route('account.recipes.rating.store', $recipe), ['value' => 5])
        ->assertForbidden();
});

test('a banned moderator loses access to the members list', function () {
    $this->actingAs(User::factory()->moderator()->banned()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

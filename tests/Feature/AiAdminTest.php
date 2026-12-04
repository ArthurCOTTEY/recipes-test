<?php

use App\Enums\AiGenerationStatus;
use App\Enums\AiGenerationType;
use App\Enums\RecipeStatus;
use App\Jobs\Ai\TranslateRecipe;
use App\Models\AiGeneration;
use App\Models\AiProductionPlan;
use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = User::factory()->editor()->create(['username' => 'mijote']);
});

test('only editors and admins reach the AI cockpit', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.ai.index'))->assertForbidden();
    $this->actingAs(User::factory()->moderator()->create())->get(route('admin.ai.index'))->assertForbidden();
    $this->actingAs(User::factory()->moderator()->create())
        ->post(route('admin.ai.recipes.store'), ['theme' => 'Soupe', 'locale' => 'fr'])
        ->assertForbidden();

    AiGeneration::factory()->count(3)->create();

    $this->actingAs($this->editor)
        ->get(route('admin.ai.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/ai/index')
            ->where('provider.name', 'fake')
            ->where('provider.unavailableReason', null)
            ->has('generations.data', 3)
            ->has('generations.links')
            ->has('budget.today'));
});

test('editors generate a recipe from the cockpit', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.ai.recipes.store'), [
            'theme' => 'Tarte fine aux pommes',
            'locale' => 'fr',
            'locales' => ['en'],
            'with_image' => false,
            'auto_publish' => false,
        ])
        ->assertRedirect(route('admin.ai.index'));

    $recipe = Recipe::query()->sole();
    expect($recipe->status)->toBe(RecipeStatus::PendingReview)
        ->and(AiGeneration::query()->where('requested_by', $this->editor->id)->count())->toBeGreaterThan(1);

    $this->get(route('admin.recipes.review'))
        ->assertInertia(fn (Assert $page) => $page->where('recipes.data.0.quality.passed', true));
});

test('generation requests are validated', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.ai.recipes.store'), ['theme' => 'x', 'locale' => 'it', 'locales' => ['zz']])
        ->assertSessionHasErrors(['theme', 'locale', 'locales.0']);

    expect(AiGeneration::query()->count())->toBe(0);
});

test('production plans are managed from the cockpit', function () {
    $this->actingAs($this->editor)
        ->post(route('admin.ai.plans.store'), [
            'name' => 'Soupes d’hiver',
            'is_active' => true,
            'recipes_per_run' => 2,
            'source_locale' => 'fr',
            'locales' => ['en', 'de'],
            'themes' => "velouté de potiron\n\n  soupe à l'oignon  \n",
            'auto_publish' => false,
            'with_image' => true,
        ])
        ->assertRedirect(route('admin.ai.index'));

    $plan = AiProductionPlan::query()->sole();
    expect($plan->themes)->toBe(['velouté de potiron', "soupe à l'oignon"])
        ->and($plan->locales)->toBe(['en', 'de']);

    $this->put(route('admin.ai.plans.update', $plan), [...$plan->only(['name', 'source_locale', 'locales', 'themes']), 'recipes_per_run' => 50])
        ->assertSessionHasErrors('recipes_per_run');

    $this->delete(route('admin.ai.plans.destroy', $plan))->assertRedirect();
    expect(AiProductionPlan::query()->count())->toBe(0);
});

test('editors use the AI assistant from the recipe editor', function () {
    $recipe = Recipe::factory()->translated(['fr'])->withContent()->create();

    $this->actingAs($this->editor)
        ->get(route('account.recipes.edit', $recipe))
        ->assertInertia(fn (Assert $page) => $page->where('ai.unavailableReason', null)->has('ai.generations', 0));

    $this->post(route('account.recipes.ai.store', $recipe), ['action' => 'translate', 'locale' => 'es'])->assertRedirect();
    expect($recipe->translations()->where('locale', 'es')->value('origin'))->toBe('ai');

    $this->post(route('account.recipes.ai.store', $recipe), ['action' => 'translate', 'locale' => 'fr'])->assertSessionHasErrors('locale');
    $this->post(route('account.recipes.ai.store', $recipe), ['action' => 'seo', 'locale' => 'de'])->assertSessionHasErrors('locale');
    $this->post(route('account.recipes.ai.store', $recipe), ['action' => 'dance', 'locale' => 'fr'])->assertSessionHasErrors('action');

    $this->get(route('account.recipes.edit', $recipe))
        ->assertInertia(fn (Assert $page) => $page
            ->has('ai.generations', 1)
            ->where('ai.generations.0.status', AiGenerationStatus::Succeeded->value));
});

test('members and authors without the editor role get no AI assistant', function () {
    $recipe = Recipe::factory()->translated(['fr'])->create();

    $this->actingAs($recipe->author)
        ->get(route('account.recipes.edit', $recipe))
        ->assertInertia(fn (Assert $page) => $page->where('ai', null));

    $this->post(route('account.recipes.ai.store', $recipe), ['action' => 'seo', 'locale' => 'fr'])->assertForbidden();
    expect(AiGeneration::query()->count())->toBe(0);
});

test('comment moderation is paginated', function () {
    Comment::factory()->count(31)->create();

    $this->actingAs(User::factory()->moderator()->create())
        ->get(route('admin.comments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('comments.data', 30)
            ->where('comments.links.next', fn (?string $next) => str_contains((string) $next, 'page=2')));
});

test('failed generations can be retried and costs are reported per period', function () {
    Queue::fake();
    $recipe = Recipe::factory()->translated(['fr'])->create();
    $failed = AiGeneration::factory()->costing(0.02)->create([
        'type' => AiGenerationType::Translation,
        'status' => AiGenerationStatus::Failed,
        'locale' => 'en',
        'subject_type' => 'recipe',
        'subject_id' => $recipe->id,
    ]);
    $succeeded = AiGeneration::factory()->costing(0.5)->create();

    $this->actingAs($this->editor)
        ->get(route('admin.ai.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('costs.daily.0.period', now()->format('Y-m-d'))
            ->where('costs.daily.0.count', 2)
            ->where('costs.daily.0.failed', 1)
            ->where('costs.monthly.0.cost', 0.52));

    $this->actingAs($this->editor)->post(route('admin.ai.generations.retry', $failed))->assertRedirect();
    $this->actingAs($this->editor)->post(route('admin.ai.generations.retry', $succeeded))->assertRedirect();

    $retry = AiGeneration::query()->latest('id')->firstOrFail();

    expect(AiGeneration::query()->count())->toBe(3)
        ->and($retry->type)->toBe(AiGenerationType::Translation)
        ->and($retry->status)->toBe(AiGenerationStatus::Pending)
        ->and($retry->locale)->toBe('en')
        ->and($retry->subject_id)->toBe($recipe->id);

    Queue::assertPushed(TranslateRecipe::class, 1);

    $this->actingAs(User::factory()->moderator()->create())
        ->post(route('admin.ai.generations.retry', $failed))
        ->assertForbidden();
});

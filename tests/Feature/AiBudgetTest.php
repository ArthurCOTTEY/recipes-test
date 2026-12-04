<?php

use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\User;
use App\Services\Ai\AiRecipeAssistant;
use App\Services\Ai\BudgetGuard;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Exceptions\BudgetExceededException;
use App\Services\Ai\Providers\OpenAiProvider;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    User::factory()->editor()->create(['username' => 'mijote']);
});

function useOpenAi(?string $key, float $daily, float $monthly): void
{
    config([
        'ai.provider' => 'openai',
        'ai.openai.api_key' => $key,
        'ai.budget.daily_usd' => $daily,
        'ai.budget.monthly_usd' => $monthly,
    ]);
    app()->forgetInstance(AiProvider::class);
}

test('the real provider is never called without a key and a budget', function (?string $key, float $daily, float $monthly) {
    Http::fake();
    useOpenAi($key, $daily, $monthly);

    expect(app(AiProvider::class))->toBeInstanceOf(OpenAiProvider::class);

    $generation = app(AiRecipeAssistant::class)->generateRecipe('Soupe de potiron', 'fr');

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Disabled);
    Http::assertNothingSent();
})->with([
    'no key' => [null, 5, 50],
    'no daily budget' => ['sk-test', 0, 50],
    'no monthly budget' => ['sk-test', 5, 0],
]);

test('the fake provider is used by default and costs nothing', function () {
    expect(config('ai.provider'))->toBe('fake');

    $generation = app(AiRecipeAssistant::class)->generateRecipe('Soupe de potiron', 'fr');

    expect($generation->fresh())
        ->status->toBe(AiGenerationStatus::Succeeded)
        ->provider->toBe('fake')
        ->cost_usd->toEqual('0.000000');
});

test('calls are skipped once the daily or monthly budget is spent', function (float $spentToday, float $spentEarlierThisMonth) {
    $this->travelTo(now()->startOfMonth()->addDays(10)->setTime(12, 0));
    Http::fake();
    useOpenAi('sk-test', daily: 1, monthly: 10);
    AiGeneration::factory()->costing($spentToday)->create();
    AiGeneration::factory()->costing($spentEarlierThisMonth)->create(['created_at' => now()->subDays(5)]);

    $generation = app(AiRecipeAssistant::class)->generateRecipe('Soupe de potiron', 'fr');

    expect($generation->fresh())
        ->status->toBe(AiGenerationStatus::SkippedBudget)
        ->cost_usd->toEqual('0.000000');
    Http::assertNothingSent();
})->with([
    'daily' => [0.99, 0],
    'monthly' => [0, 9.99],
]);

test('the guard counts reservations of running calls', function () {
    config(['ai.budget.daily_usd' => 1, 'ai.budget.monthly_usd' => 10]);
    AiGeneration::factory()->costing(0.6)->create(['status' => AiGenerationStatus::Running]);

    expect(fn () => app(BudgetGuard::class)->ensureCanSpend(0.5))->toThrow(BudgetExceededException::class);
    app(BudgetGuard::class)->ensureCanSpend(0.3);
    expect(app(BudgetGuard::class)->usage()['today'])->toBe(0.6);
});

test('the real cost is recorded from the usage returned', function () {
    useOpenAi('sk-test', daily: 5, monthly: 50);
    Http::fake(['*' => Http::response([
        'status' => 'completed',
        'model' => 'gpt-6.2-sol',
        'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"title":"x"}']]]],
        'usage' => ['input_tokens' => 2000, 'output_tokens' => 1000],
    ])]);

    $generation = app(AiRecipeAssistant::class)->generateRecipe('Soupe de potiron', 'fr');

    expect($generation->fresh())
        ->status->toBe(AiGenerationStatus::Failed)
        ->input_tokens->toBe(2000)
        ->output_tokens->toBe(1000)
        ->cost_usd->toEqual('0.014000')
        ->error->toContain('Invalid output');
});

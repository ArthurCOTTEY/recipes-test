<?php

use App\Services\Ai\AiPricing;
use App\Services\Ai\Data\ImageRequest;
use App\Services\Ai\Data\StructuredRequest;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\Ai\Providers\OpenAiProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function openAi(?string $key = 'sk-test', float $daily = 5, float $monthly = 50): OpenAiProvider
{
    return new OpenAiProvider([
        'api_key' => $key,
        'base_url' => 'https://api.openai.test/v1',
        'text_model' => 'gpt-6.2-sol',
        'image_model' => 'gpt-image-2',
        'timeout' => 30,
        'image_quality' => 'medium',
    ], $daily, $monthly);
}

function structuredRequest(): StructuredRequest
{
    return new StructuredRequest('recipe_seo', ['type' => 'object'], 'Write metadata.', '{"title":"Soupe"}', 400, []);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function responsesPayload(array $overrides = []): array
{
    return [
        'object' => 'response',
        'status' => 'completed',
        'model' => 'gpt-6.2-sol-2026-11-01',
        'output' => [
            ['type' => 'reasoning', 'summary' => []],
            ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"seo_title":"Soupe"}', 'annotations' => []]]],
        ],
        'usage' => ['input_tokens' => 1000, 'input_tokens_details' => ['cached_tokens' => 200], 'output_tokens' => 500],
        ...$overrides,
    ];
}

test('the provider is disabled without an API key or a budget', function () {
    expect(openAi(key: '')->unavailableReason())->toBe('missing_api_key')
        ->and(openAi(daily: 0)->unavailableReason())->toBe('missing_budget')
        ->and(openAi(monthly: 0)->unavailableReason())->toBe('missing_budget')
        ->and(openAi()->unavailableReason())->toBeNull();
});

test('structured calls use the Responses API with a strict JSON schema', function () {
    Http::fake(['api.openai.test/v1/responses' => Http::response(responsesPayload())]);

    $result = openAi()->structured(structuredRequest());

    expect($result->data)->toBe(['seo_title' => 'Soupe'])
        ->and($result->model)->toBe('gpt-6.2-sol-2026-11-01')
        ->and($result->inputTokens)->toBe(1000)
        ->and($result->cachedInputTokens)->toBe(200)
        ->and($result->outputTokens)->toBe(500);

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer sk-test')
        && $request['model'] === 'gpt-6.2-sol'
        && $request['store'] === false
        && $request['max_output_tokens'] === 400
        && $request['text']['format'] === ['type' => 'json_schema', 'name' => 'recipe_seo', 'schema' => ['type' => 'object'], 'strict' => true]);
});

test('unusable answers are rejected', function (array $payload, string $message) {
    Http::fake(['*' => Http::response(responsesPayload($payload))]);

    expect(fn () => openAi()->structured(structuredRequest()))->toThrow(AiProviderException::class, $message);
})->with([
    'incomplete' => [['status' => 'incomplete', 'incomplete_details' => ['reason' => 'max_output_tokens']], 'max_output_tokens'],
    'refusal' => [['output' => [['type' => 'message', 'content' => [['type' => 'refusal', 'refusal' => 'No']]]]], 'refused'],
    'not json' => [['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Hello']]]]], 'not valid JSON'],
]);

test('rate limits and server errors are retryable, client errors are not', function (int $status, bool $retryable) {
    Http::fake(['*' => Http::response(['error' => ['message' => 'Oops']], $status)]);

    try {
        openAi()->structured(structuredRequest());
        $this->fail('An exception was expected.');
    } catch (AiProviderException $exception) {
        expect($exception->retryable)->toBe($retryable)
            ->and($exception->getMessage())->toContain((string) $status);
    }
})->with([[429, true], [500, true], [503, true], [400, false], [401, false]]);

test('images are decoded from base64', function () {
    Http::fake(['api.openai.test/v1/images/generations' => Http::response(['data' => [['b64_json' => base64_encode('PNGDATA')]]])]);

    $result = openAi()->image(new ImageRequest('A soup'));

    expect($result->bytes)->toBe('PNGDATA');
    Http::assertSent(fn (Request $request) => $request['model'] === 'gpt-image-2' && $request['size'] === '1536x1024' && $request['n'] === 1);
});

test('costs follow the configured prices and unknown models use the highest rate', function () {
    $pricing = app(AiPricing::class);

    // 800 uncached × $2 + 200 cached × $0.10 + 500 output × $10, per million tokens.
    expect($pricing->cost('openai', 'gpt-6.2-sol-2026-11-01', 1000, 500, 200))->toBe(0.00662)
        ->and($pricing->cost('openai', 'mystery-model', 1_000_000, 0))->toBe(8.0)
        ->and($pricing->cost('fake', 'gpt-6.2-sol', 1_000_000, 1_000_000))->toBe(0.0);
});

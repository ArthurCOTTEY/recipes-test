<?php

namespace App\Services\Ai\Providers;

use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Data\ImageRequest;
use App\Services\Ai\Data\ImageResult;
use App\Services\Ai\Data\StructuredRequest;
use App\Services\Ai\Data\StructuredResult;
use App\Services\Ai\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use JsonException;

/**
 * OpenAI through the Responses API (Structured Outputs, strict JSON schema)
 * and the Images API. Plain HTTP client: easy to fake in tests.
 */
class OpenAiProvider implements AiProvider
{
    /**
     * @param  array{api_key: string|null, base_url: string, text_model: string, image_model: string, timeout: int, image_quality: string}  $config
     */
    public function __construct(
        private array $config,
        private float $dailyBudget,
        private float $monthlyBudget,
    ) {}

    public function name(): string
    {
        return 'openai';
    }

    public function unavailableReason(): ?string
    {
        if (blank($this->config['api_key'])) {
            return 'missing_api_key';
        }

        if ($this->dailyBudget <= 0 || $this->monthlyBudget <= 0) {
            return 'missing_budget';
        }

        return null;
    }

    public function textModel(): string
    {
        return $this->config['text_model'];
    }

    public function imageModel(): string
    {
        return $this->config['image_model'];
    }

    public function structured(StructuredRequest $request): StructuredResult
    {
        $response = $this->send('responses', [
            'model' => $this->textModel(),
            'instructions' => $request->instructions,
            'input' => $request->input,
            'max_output_tokens' => $request->maxOutputTokens,
            'store' => false,
            'text' => [
                'format' => [
                    'type' => 'json_schema',
                    'name' => $request->schemaName,
                    'schema' => $request->schema,
                    'strict' => true,
                ],
            ],
        ]);

        $status = $response->json('status');

        if ($status !== 'completed') {
            $reason = $response->json('incomplete_details.reason') ?? $response->json('error.message') ?? 'unknown';

            throw new AiProviderException("Response not completed ({$status}): {$reason}");
        }

        $text = null;

        foreach ((array) $response->json('output', []) as $item) {
            foreach ((array) ($item['content'] ?? []) as $content) {
                if (($content['type'] ?? null) === 'refusal') {
                    throw new AiProviderException('The model refused the request.');
                }

                if (($content['type'] ?? null) === 'output_text') {
                    $text = (string) ($content['text'] ?? '');
                }
            }
        }

        if ($text === null) {
            throw new AiProviderException('The response contains no output text.');
        }

        try {
            $data = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AiProviderException('The output is not valid JSON.');
        }

        if (! is_array($data)) {
            throw new AiProviderException('The output is not a JSON object.');
        }

        return new StructuredResult(
            data: $data,
            model: (string) ($response->json('model') ?? $this->textModel()),
            inputTokens: (int) $response->json('usage.input_tokens', 0),
            outputTokens: (int) $response->json('usage.output_tokens', 0),
            cachedInputTokens: (int) $response->json('usage.input_tokens_details.cached_tokens', 0),
        );
    }

    public function image(ImageRequest $request): ImageResult
    {
        $response = $this->send('images/generations', [
            'model' => $this->imageModel(),
            'prompt' => $request->prompt,
            'size' => $request->size,
            'quality' => $request->quality,
            'output_format' => 'png',
            'n' => 1,
        ]);

        $encoded = $response->json('data.0.b64_json');
        $bytes = is_string($encoded) ? base64_decode($encoded, true) : false;

        if ($bytes === false || $bytes === '') {
            throw new AiProviderException('The image response contains no image.');
        }

        return new ImageResult(
            bytes: $bytes,
            model: $this->imageModel(),
            inputTokens: (int) $response->json('usage.input_tokens', 0),
            outputTokens: (int) $response->json('usage.output_tokens', 0),
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $endpoint, array $payload): Response
    {
        try {
            $response = $this->client()->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            throw new AiProviderException('Connection error: '.$exception->getMessage(), retryable: true);
        }

        if ($response->failed()) {
            $message = $response->json('error.message');

            throw new AiProviderException(
                sprintf('HTTP %d: %s', $response->status(), is_string($message) ? $message : 'error'),
                retryable: $response->status() === 429 || $response->serverError(),
            );
        }

        return $response;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->config['base_url'])
            ->withToken((string) $this->config['api_key'])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout($this->config['timeout']);
    }
}

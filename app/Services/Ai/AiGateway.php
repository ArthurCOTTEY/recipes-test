<?php

namespace App\Services\Ai;

use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Services\Ai\Contracts\AiProvider;
use App\Services\Ai\Data\ImageRequest;
use App\Services\Ai\Data\ImageResult;
use App\Services\Ai\Data\StructuredRequest;
use App\Services\Ai\Data\StructuredResult;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Exceptions\BudgetExceededException;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;

/**
 * The only way business code calls the AI provider: checks availability and
 * budget (reserving the estimated cost under a lock), records usage, cost
 * and errors on the generation.
 */
class AiGateway
{
    public function __construct(
        private AiProvider $provider,
        private BudgetGuard $budget,
        private AiPricing $pricing,
    ) {}

    public function provider(): AiProvider
    {
        return $this->provider;
    }

    /**
     * @throws AiUnavailableException|BudgetExceededException|AiProviderException
     */
    public function structured(AiGeneration $generation, StructuredRequest $request): StructuredResult
    {
        $estimate = $this->pricing->estimateText(
            $this->provider->name(),
            $this->provider->textModel(),
            $request->instructions.$request->input,
            $request->maxOutputTokens,
        );

        return $this->call($generation, $this->provider->textModel(), $estimate, function () use ($generation, $request): StructuredResult {
            $result = $this->provider->structured($request);

            $generation->forceFill([
                'model' => $result->model,
                'output' => $result->data,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'cost_usd' => $this->pricing->cost($this->provider->name(), $result->model, $result->inputTokens, $result->outputTokens, $result->cachedInputTokens),
            ]);

            return $result;
        });
    }

    /**
     * @throws AiUnavailableException|BudgetExceededException|AiProviderException
     */
    public function image(AiGeneration $generation, ImageRequest $request): ImageResult
    {
        $estimate = $this->pricing->estimateImage($this->provider->name());

        return $this->call($generation, $this->provider->imageModel(), $estimate, function () use ($generation, $request): ImageResult {
            $result = $this->provider->image($request);
            $cost = $result->outputTokens > 0
                ? $this->pricing->cost($this->provider->name(), $result->model, $result->inputTokens, $result->outputTokens)
                : $this->pricing->estimateImage($this->provider->name());

            $generation->forceFill([
                'model' => $result->model,
                'input_tokens' => $result->inputTokens,
                'output_tokens' => $result->outputTokens,
                'images_count' => 1,
                'cost_usd' => $cost,
            ]);

            return $result;
        });
    }

    /**
     * Marks a generation whose output was rejected after the call (the cost stays).
     */
    public function fail(AiGeneration $generation, string $error): void
    {
        $generation->forceFill([
            'status' => AiGenerationStatus::Failed,
            'error' => mb_substr($error, 0, 1000),
            'finished_at' => Date::now(),
        ])->save();
    }

    public function succeed(AiGeneration $generation): void
    {
        $generation->forceFill([
            'status' => AiGenerationStatus::Succeeded,
            'error' => null,
            'finished_at' => Date::now(),
        ])->save();
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    private function call(AiGeneration $generation, string $model, float $estimate, Closure $callback): mixed
    {
        if ($reason = $this->provider->unavailableReason()) {
            $generation->forceFill([
                'status' => AiGenerationStatus::Disabled,
                'provider' => $this->provider->name(),
                'error' => $reason,
                'finished_at' => Date::now(),
            ])->save();

            throw new AiUnavailableException($reason);
        }

        Cache::lock('ai-budget', 10)->block(10, function () use ($generation, $model, $estimate): void {
            try {
                $this->budget->ensureCanSpend($estimate);
            } catch (BudgetExceededException $exception) {
                $generation->forceFill([
                    'status' => AiGenerationStatus::SkippedBudget,
                    'provider' => $this->provider->name(),
                    'error' => $exception->getMessage(),
                    'finished_at' => Date::now(),
                ])->save();

                throw $exception;
            }

            $generation->forceFill([
                'status' => AiGenerationStatus::Running,
                'provider' => $this->provider->name(),
                'model' => $model,
                'cost_usd' => $estimate,
                'error' => null,
                'started_at' => Date::now(),
            ])->save();
        });

        try {
            $result = $callback();
        } catch (AiProviderException $exception) {
            $generation->forceFill([
                'status' => $exception->retryable ? AiGenerationStatus::Pending : AiGenerationStatus::Failed,
                'cost_usd' => 0,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
                'finished_at' => $exception->retryable ? null : Date::now(),
            ])->save();

            throw $exception;
        }

        $generation->save();

        return $result;
    }
}

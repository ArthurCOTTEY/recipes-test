<?php

namespace App\Jobs\Ai;

use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\Recipe;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Exceptions\AiProviderException;
use App\Services\Ai\Exceptions\AiUnavailableException;
use App\Services\Ai\Exceptions\BudgetExceededException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Common lifecycle of an AI job: idempotent, budget and availability errors
 * are recorded (not retried), transient provider errors are retried, and
 * invalid outputs fail the generation.
 */
abstract class AiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public AiGeneration $generation)
    {
        $this->onQueue('ai');
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(AiGateway $gateway): void
    {
        $this->generation->refresh();

        if ($this->generation->status->isFinished()) {
            return;
        }

        try {
            $this->run($gateway);
            $gateway->succeed($this->generation);
        } catch (AiUnavailableException|BudgetExceededException) {
            return;
        } catch (AiProviderException $exception) {
            if ($exception->retryable) {
                throw $exception;
            }

            if (! $this->generation->refresh()->status->isFinished()) {
                $gateway->fail($this->generation, $exception->getMessage());
            }
        } catch (ValidationException $exception) {
            $gateway->fail($this->generation, 'Invalid output: '.json_encode($exception->errors(), JSON_UNESCAPED_UNICODE));
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->generation->refresh();

        if (! $this->generation->status->isFinished()) {
            $this->generation->forceFill([
                'status' => AiGenerationStatus::Failed,
                'error' => mb_substr($exception?->getMessage() ?? 'Job failed', 0, 1000),
                'finished_at' => now(),
            ])->save();
        }
    }

    /**
     * @throws AiUnavailableException|BudgetExceededException|AiProviderException|ValidationException
     */
    abstract protected function run(AiGateway $gateway): void;

    protected function recipe(): Recipe
    {
        $subject = $this->generation->loadMissing('subject')->subject;

        if (! $subject instanceof Recipe) {
            throw new AiProviderException('The generation has no recipe.');
        }

        return $subject;
    }
}

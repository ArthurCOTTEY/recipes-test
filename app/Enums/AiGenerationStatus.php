<?php

namespace App\Enums;

enum AiGenerationStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case SkippedBudget = 'skipped_budget';
    case Disabled = 'disabled';

    public function isFinished(): bool
    {
        return ! in_array($this, [self::Pending, self::Running], true);
    }

    /**
     * Generations that ended without a result and may be started again.
     */
    public function isRetryable(): bool
    {
        return in_array($this, [self::Failed, self::SkippedBudget, self::Disabled], true);
    }
}

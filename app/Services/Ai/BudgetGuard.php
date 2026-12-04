<?php

namespace App\Services\Ai;

use App\Models\AiGeneration;
use App\Services\Ai\Exceptions\BudgetExceededException;
use Illuminate\Support\Facades\Date;

/**
 * Daily and monthly spending caps, checked before every paid call.
 */
class BudgetGuard
{
    /**
     * @throws BudgetExceededException
     */
    public function ensureCanSpend(float $estimatedUsd): void
    {
        if ($estimatedUsd <= 0) {
            return;
        }

        $usage = $this->usage();

        if ($usage['daily_limit'] < $usage['today'] + $estimatedUsd) {
            throw new BudgetExceededException('Daily AI budget reached.');
        }

        if ($usage['monthly_limit'] < $usage['month'] + $estimatedUsd) {
            throw new BudgetExceededException('Monthly AI budget reached.');
        }
    }

    /**
     * Spending so far (USD), including the reservations of running calls.
     *
     * @return array{today: float, month: float, daily_limit: float, monthly_limit: float}
     */
    public function usage(): array
    {
        $now = Date::now();

        return [
            'today' => (float) AiGeneration::query()->since($now->startOfDay())->sum('cost_usd'),
            'month' => (float) AiGeneration::query()->since($now->startOfMonth())->sum('cost_usd'),
            'daily_limit' => (float) config('ai.budget.daily_usd'),
            'monthly_limit' => (float) config('ai.budget.monthly_usd'),
        ];
    }
}

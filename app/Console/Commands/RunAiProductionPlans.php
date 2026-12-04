<?php

namespace App\Console\Commands;

use App\Models\AiProductionPlan;
use App\Services\Ai\AiRecipeAssistant;
use App\Services\Ai\Contracts\AiProvider;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Queues the daily recipes of every active production plan (once per day).
 */
#[Signature('ai:run-plans {--force : Run even if a plan already ran today}')]
#[Description('Queue the AI recipes of active production plans')]
class RunAiProductionPlans extends Command
{
    public function handle(AiRecipeAssistant $assistant, AiProvider $provider): int
    {
        if ($reason = $provider->unavailableReason()) {
            $this->components->warn("AI provider unavailable ({$reason}): nothing queued.");

            return self::SUCCESS;
        }

        $plans = AiProductionPlan::query()->active()->get();

        foreach ($plans as $plan) {
            if (! $this->option('force') && $plan->last_run_at?->isToday()) {
                continue;
            }

            $themes = $plan->themes;

            if ($themes === []) {
                continue;
            }

            for ($index = 0; $index < $plan->recipes_per_run; $index++) {
                $theme = $themes[($plan->runs_count * $plan->recipes_per_run + $index) % count($themes)];

                $assistant->generateRecipe(
                    theme: $theme,
                    locale: $plan->source_locale,
                    locales: $plan->locales,
                    withImage: $plan->with_image,
                    autoPublish: $plan->auto_publish,
                    plan: $plan,
                );
            }

            $plan->forceFill(['runs_count' => $plan->runs_count + 1, 'last_run_at' => now()])->save();
            $this->components->info("{$plan->name}: {$plan->recipes_per_run} recipe(s) queued.");
        }

        return self::SUCCESS;
    }
}

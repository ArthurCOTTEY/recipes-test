<?php

namespace App\Services\Ai;

/**
 * Converts token usage into an estimated USD cost from config/ai.php.
 */
class AiPricing
{
    /**
     * Cost of a call; unknown models are priced at the most expensive known rate
     * so that budgets err on the safe side.
     */
    public function cost(string $provider, string $model, int $inputTokens, int $outputTokens, int $cachedInputTokens = 0): float
    {
        if ($provider === 'fake') {
            return 0.0;
        }

        $rates = $this->rates($model);
        $uncached = max(0, $inputTokens - $cachedInputTokens);

        return round(
            ($uncached * $rates['input'] + $cachedInputTokens * $rates['cached_input'] + $outputTokens * $rates['output']) / 1_000_000,
            6,
        );
    }

    /**
     * Upper bound of a text call before it is made.
     */
    public function estimateText(string $provider, string $model, string $prompt, int $maxOutputTokens): float
    {
        return $this->cost($provider, $model, (int) ceil(mb_strlen($prompt) / 3), $maxOutputTokens);
    }

    public function estimateImage(string $provider): float
    {
        return $provider === 'fake' ? 0.0 : (float) config('ai.image_cost_estimate_usd');
    }

    /**
     * @return array{input: float, cached_input: float, output: float}
     */
    private function rates(string $model): array
    {
        /** @var array<string, array{input: float, cached_input: float, output: float}> $pricing */
        $pricing = config('ai.pricing');

        foreach ($pricing as $name => $rates) {
            if ($model === $name || str_starts_with($model, $name.'-')) {
                return $rates;
            }
        }

        $rates = collect($pricing);

        return [
            'input' => (float) $rates->max('input'),
            'cached_input' => (float) $rates->max('cached_input'),
            'output' => (float) $rates->max('output'),
        ];
    }
}

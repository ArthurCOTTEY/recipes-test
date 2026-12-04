<?php

/*
|--------------------------------------------------------------------------
| AI configuration
|--------------------------------------------------------------------------
|
| The real provider stays disabled unless AI_PROVIDER=openai, an API key AND
| a daily and a monthly budget greater than zero are all configured.
| Prices are USD per million tokens and must be checked against the official
| pricing page (developers.openai.com/api/docs/pricing) before activation.
|
*/

return [

    'provider' => env('AI_PROVIDER', 'fake'),

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'text_model' => env('AI_TEXT_MODEL', 'gpt-6.2-sol'),
        'image_model' => env('AI_IMAGE_MODEL', 'gpt-image-2'),
        'timeout' => (int) env('AI_TIMEOUT', 120),
        'image_quality' => env('AI_IMAGE_QUALITY', 'medium'),
    ],

    'budget' => [
        'daily_usd' => (float) env('AI_DAILY_BUDGET_USD', 0),
        'monthly_usd' => (float) env('AI_MONTHLY_BUDGET_USD', 0),
    ],

    'auto_publish' => (bool) env('AI_AUTO_PUBLISH', false),

    /*
    | Username of the editorial account AI recipes are attributed to.
    */
    'author_username' => env('AI_AUTHOR_USERNAME', 'mijote'),

    /*
    | USD per 1M tokens (standard tier), read on 2026-12-04.
    */
    'pricing' => [
        'gpt-6.2-astra' => ['input' => 8.00, 'cached_input' => 0.40, 'output' => 40.00],
        'gpt-6.2-sol' => ['input' => 2.00, 'cached_input' => 0.10, 'output' => 10.00],
        'gpt-6.1-terra' => ['input' => 1.00, 'cached_input' => 0.05, 'output' => 5.00],
        'gpt-6-luna' => ['input' => 0.10, 'cached_input' => 0.01, 'output' => 0.50],
        'gpt-5-mini' => ['input' => 0.25, 'cached_input' => 0.025, 'output' => 2.00],
        'gpt-image-2' => ['input' => 5.00, 'cached_input' => 1.25, 'output' => 30.00],
    ],

    /*
    | Pessimistic cost reserved before an image call (per-image prices could
    | not be confirmed); the real cost is recomputed from usage when returned.
    */
    'image_cost_estimate_usd' => (float) env('AI_IMAGE_COST_ESTIMATE_USD', 0.25),

    'max_output_tokens' => [
        'recipe' => 4000,
        'translation' => 4000,
        'enrichment' => 1500,
        'seo' => 400,
    ],

    'quality' => [
        'min_ingredients' => 3,
        'max_ingredients' => 30,
        'min_steps' => 3,
        'max_steps' => 25,
        'max_total_minutes' => 72 * 60,
        'min_servings' => 1,
        'max_servings' => 24,
        'forbidden_patterns' => [
            '~https?://~i',
            '~www\.~i',
            '~\b(kcal|calories?|kalorien|калори\w*)\b~iu',
            '~\b(avis|review|rating|reseña|bewertung|отзыв\w*)\b~iu',
        ],
    ],

];

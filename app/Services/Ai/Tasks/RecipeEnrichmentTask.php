<?php

namespace App\Services\Ai\Tasks;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Ai\Data\StructuredRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Editorial introduction and chef's tips. Only empty fields are filled.
 */
class RecipeEnrichmentTask
{
    public const PROMPT_VERSION = 'enrichment-v1';

    public function request(Recipe $recipe, string $locale): StructuredRequest
    {
        $recipe->load(['translations', 'ingredients.ingredient.translations', 'steps.translations']);
        /** @var RecipeTranslation $translation */
        $translation = $recipe->translations()->where('locale', $locale)->firstOrFail();

        return new StructuredRequest(
            schemaName: 'recipe_enrichment',
            schema: StrictSchema::object([
                'intro' => ['type' => 'string'],
                'tips' => ['type' => 'string'],
            ]),
            instructions: <<<TXT
            You write for the Mijote cooking magazine, in "{$locale}".
            - "intro": 2 to 4 warm, concrete sentences presenting the dish (origin, texture, when to serve). No invented history or anecdotes about people.
            - "tips": 2 or 3 practical tips (preparation ahead, variations, storage), as plain sentences.
            - Never mention ratings, reviews, calories, nutrition or health claims. Plain text, no markdown.
            TXT,
            input: json_encode([
                'title' => $translation->title,
                'summary' => $translation->summary,
                'ingredients' => $recipe->ingredients->map(fn ($line): ?string => $line->ingredient->translation($locale)?->name)->filter()->values()->all(),
                'steps' => $recipe->steps->map(fn ($step): ?string => $step->translation($locale)?->instruction)->filter()->values()->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            maxOutputTokens: (int) config('ai.max_output_tokens.enrichment'),
            fakeOutput: [
                'intro' => 'Introduction simulée pour le développement : un plat simple et de saison.',
                'tips' => 'Conseil simulé : préparez la base la veille, les saveurs n’en seront que meilleures.',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{intro: string, tips: string}
     *
     * @throws ValidationException
     */
    public function validate(array $data): array
    {
        /** @var array{intro: string, tips: string} $validated */
        $validated = Validator::make(TextSanitizer::deep($data), [
            'intro' => ['required', 'string', 'min:20', 'max:3000'],
            'tips' => ['required', 'string', 'min:20', 'max:2000'],
        ])->validate();

        return $validated;
    }
}

<?php

namespace App\Services\Ai\Tasks;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Ai\Data\StructuredRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Search-engine title and description of one translation.
 */
class RecipeSeoTask
{
    public const PROMPT_VERSION = 'seo-v1';

    public function request(Recipe $recipe, string $locale): StructuredRequest
    {
        $translation = $this->translation($recipe, $locale);

        return new StructuredRequest(
            schemaName: 'recipe_seo',
            schema: StrictSchema::object([
                'seo_title' => ['type' => 'string'],
                'seo_description' => ['type' => 'string'],
            ]),
            instructions: <<<TXT
            Write search metadata in "{$locale}" for this recipe page of the Mijote cooking magazine.
            - "seo_title": at most 60 characters, the dish name first, no site name, no clickbait.
            - "seo_description": 120 to 155 characters, concrete (key ingredients, time), inviting, factual.
            - Never mention ratings, reviews, calories or health claims. Plain text.
            TXT,
            input: json_encode([
                'title' => $translation->title,
                'summary' => $translation->summary,
                'total_minutes' => $recipe->totalMinutes(),
                'servings' => $recipe->servings,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            maxOutputTokens: (int) config('ai.max_output_tokens.seo'),
            fakeOutput: [
                'seo_title' => Str::limit($translation->title, 57),
                'seo_description' => Str::limit($translation->summary, 152),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{seo_title: string, seo_description: string}
     *
     * @throws ValidationException
     */
    public function validate(array $data): array
    {
        /** @var array{seo_title: string, seo_description: string} $validated */
        $validated = Validator::make(TextSanitizer::deep($data), [
            'seo_title' => ['required', 'string', 'min:10', 'max:70'],
            'seo_description' => ['required', 'string', 'min:50', 'max:170'],
        ])->validate();

        return $validated;
    }

    public function translation(Recipe $recipe, string $locale): RecipeTranslation
    {
        /** @var RecipeTranslation $translation */
        $translation = $recipe->translations()->where('locale', $locale)->firstOrFail();

        return $translation;
    }
}

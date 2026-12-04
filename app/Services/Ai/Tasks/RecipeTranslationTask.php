<?php

namespace App\Services\Ai\Tasks;

use App\Models\Recipe;
use App\Models\RecipeTranslation;
use App\Services\Ai\Data\StructuredRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Translation of the textual fields of a recipe. Quantities, units and
 * durations are never sent: they live in non-translated columns.
 */
class RecipeTranslationTask
{
    public const PROMPT_VERSION = 'translation-v1';

    public function request(Recipe $recipe, string $target): StructuredRequest
    {
        $source = $this->source($recipe);
        $string = ['type' => 'string'];

        $instructions = <<<TXT
        Translate this recipe from "{$recipe->original_locale}" to "{$target}" (ISO 639-1) for a cooking magazine.
        Rules:
        - Natural, idiomatic culinary wording for native readers; keep the meaning exactly.
        - Keep every "id" unchanged and return every item, in the same order.
        - Ingredient "name" is singular, "plural_name" is plural (same as name if invariable).
        - Do not add, remove or convert any quantity, unit, time or temperature.
        - Plain text only, no markdown, no URLs, no comments of your own.
        TXT;

        return new StructuredRequest(
            schemaName: 'recipe_translation',
            schema: StrictSchema::object([
                'title' => $string,
                'summary' => $string,
                'intro' => $string,
                'tips' => $string,
                'ingredients' => ['type' => 'array', 'items' => StrictSchema::object([
                    'id' => ['type' => 'integer'],
                    'name' => $string,
                    'plural_name' => $string,
                    'note' => $string,
                ])],
                'steps' => ['type' => 'array', 'items' => StrictSchema::object([
                    'id' => ['type' => 'integer'],
                    'instruction' => $string,
                ])],
            ]),
            instructions: $instructions,
            input: json_encode($source, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            maxOutputTokens: (int) config('ai.max_output_tokens.translation'),
            fakeOutput: $this->fake($source, $target),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, summary: string, intro: string, tips: string, ingredients: list<array{id: int, name: string, plural_name: string, note: string}>, steps: list<array{id: int, instruction: string}>}
     *
     * @throws ValidationException
     */
    public function validate(Recipe $recipe, array $data): array
    {
        $ingredientIds = $recipe->ingredients()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $stepIds = $recipe->steps()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();

        $validator = Validator::make(TextSanitizer::deep($data), [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'summary' => ['required', 'string', 'min:10', 'max:300'],
            'intro' => ['present', 'nullable', 'string', 'max:3000'],
            'tips' => ['present', 'nullable', 'string', 'max:2000'],
            'ingredients' => ['present', 'array', 'size:'.count($ingredientIds)],
            'ingredients.*.id' => ['required', 'integer', 'distinct', 'in:'.implode(',', $ingredientIds ?: [0])],
            'ingredients.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'ingredients.*.plural_name' => ['present', 'nullable', 'string', 'max:100'],
            'ingredients.*.note' => ['present', 'nullable', 'string', 'max:160'],
            'steps' => ['present', 'array', 'size:'.count($stepIds)],
            'steps.*.id' => ['required', 'integer', 'distinct', 'in:'.implode(',', $stepIds ?: [0])],
            'steps.*.instruction' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        /** @var array{title: string, summary: string, intro: string, tips: string, ingredients: list<array{id: int, name: string, plural_name: string, note: string}>, steps: list<array{id: int, instruction: string}>} $validated */
        $validated = $validator->validate();

        return $validated;
    }

    /**
     * @return array{title: string, summary: string, intro: string, tips: string, ingredients: list<array{id: int, name: string, plural_name: string, note: string}>, steps: list<array{id: int, instruction: string}>}
     */
    private function source(Recipe $recipe): array
    {
        $locale = $recipe->original_locale;
        $recipe->load(['translations', 'ingredients.translations', 'ingredients.ingredient.translations', 'steps.translations']);
        /** @var RecipeTranslation $translation */
        $translation = $recipe->translation($locale);

        return [
            'title' => $translation->title,
            'summary' => $translation->summary,
            'intro' => (string) $translation->intro,
            'tips' => (string) $translation->tips,
            'ingredients' => array_values($recipe->ingredients->map(fn ($line): array => [
                'id' => $line->id,
                'name' => (string) $line->ingredient->translation($locale)?->name,
                'plural_name' => (string) $line->ingredient->translation($locale)?->plural_name,
                'note' => (string) $line->translation($locale)?->note,
            ])->all()),
            'steps' => array_values($recipe->steps->map(fn ($step): array => [
                'id' => $step->id,
                'instruction' => (string) $step->translation($locale)?->instruction,
            ])->all()),
        ];
    }

    /**
     * @param  array{title: string, summary: string, intro: string, tips: string, ingredients: list<array{id: int, name: string, plural_name: string, note: string}>, steps: list<array{id: int, instruction: string}>}  $source
     * @return array<string, mixed>
     */
    private function fake(array $source, string $target): array
    {
        $tag = '['.strtoupper($target).'] ';

        return [
            'title' => $tag.$source['title'],
            'summary' => $tag.$source['summary'],
            'intro' => $source['intro'] === '' ? '' : $tag.$source['intro'],
            'tips' => $source['tips'] === '' ? '' : $tag.$source['tips'],
            'ingredients' => array_map(fn (array $line): array => [
                ...$line,
                'name' => $line['name'].' ('.$target.')',
                'plural_name' => $line['plural_name'] === '' ? '' : $line['plural_name'].' ('.$target.')',
            ], $source['ingredients']),
            'steps' => array_map(fn (array $step): array => [...$step, 'instruction' => $tag.$step['instruction']], $source['steps']),
        ];
    }
}

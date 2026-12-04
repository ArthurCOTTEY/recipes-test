<?php

namespace App\Services\Ai\Tasks;

use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Models\Category;
use App\Models\Tag;
use App\Services\Ai\Data\StructuredRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A complete recipe written in one language from a short theme.
 * The schema has no field for nutrition facts, ratings or reviews.
 */
class RecipeGenerationTask
{
    public const PROMPT_VERSION = 'recipe-v1';

    /**
     * @param  array{theme: string, locale: string}  $input
     */
    public function request(array $input): StructuredRequest
    {
        $categories = $this->categories($input['locale']);
        $tags = $this->tags($input['locale']);

        $instructions = <<<TXT
        You are the recipe editor of Mijote, a cooking magazine. Write ONE original, realistic, home-cookable recipe
        in the language "{$input['locale']}" (ISO 639-1), with natural native wording.
        Rules:
        - Quantities must be plausible for the number of servings; use metric units from the allowed list.
        - Ingredient names are generic (no brands), singular in "name" and plural in "plural_name".
        - Steps are precise, in order, one action per step, with a duration in minutes when relevant.
        - Never invent nutrition facts, calories, ratings, reviews, testimonials, awards or a human author.
        - No URLs, no emojis, no markdown, plain text only.
        - Choose the category and tags only from the given lists ("" / empty list if none fits).
        TXT;

        return new StructuredRequest(
            schemaName: 'recipe',
            schema: $this->schema(array_keys($categories), array_keys($tags)),
            instructions: $instructions,
            input: json_encode([
                'theme' => $input['theme'],
                'categories' => $categories,
                'tags' => $tags,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            maxOutputTokens: (int) config('ai.max_output_tokens.recipe'),
            fakeOutput: $this->fake($input['theme'], array_key_first($categories)),
        );
    }

    /**
     * Validates the (untrusted) output and returns the cleaned data.
     *
     * @param  array<string, mixed>  $data
     * @return array{title: string, summary: string, intro: string, tips: string, difficulty: string, prep_minutes: int, cook_minutes: int, rest_minutes: int, servings: int, category: string, tags: list<string>, ingredients: list<array{name: string, plural_name: string, quantity: float|int|null, unit: string|null, note: string, optional: bool}>, steps: list<array{instruction: string, duration_minutes: int|null}>}
     *
     * @throws ValidationException
     */
    public function validate(array $data): array
    {
        /** @var array{title: string, summary: string, intro: string, tips: string, difficulty: string, prep_minutes: int, cook_minutes: int, rest_minutes: int, servings: int, category: string, tags: list<string>, ingredients: list<array{name: string, plural_name: string, quantity: float|int|null, unit: string|null, note: string, optional: bool}>, steps: list<array{instruction: string, duration_minutes: int|null}>} $validated */
        $validated = Validator::make(TextSanitizer::deep($data), [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'summary' => ['required', 'string', 'min:10', 'max:300'],
            'intro' => ['present', 'nullable', 'string', 'max:3000'],
            'tips' => ['present', 'nullable', 'string', 'max:2000'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'prep_minutes' => ['required', 'integer', 'between:0,1440'],
            'cook_minutes' => ['required', 'integer', 'between:0,1440'],
            'rest_minutes' => ['required', 'integer', 'between:0,4320'],
            'servings' => ['required', 'integer', 'between:1,50'],
            'category' => ['present', 'nullable', 'string', 'max:140'],
            'tags' => ['present', 'array', 'max:10'],
            'tags.*' => ['string', 'max:100'],
            'ingredients' => ['required', 'array', 'min:1', 'max:40'],
            'ingredients.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'ingredients.*.plural_name' => ['present', 'nullable', 'string', 'max:100'],
            'ingredients.*.quantity' => ['present', 'nullable', 'numeric', 'gt:0', 'max:100000'],
            'ingredients.*.unit' => ['present', 'nullable', Rule::enum(Unit::class)],
            'ingredients.*.note' => ['present', 'nullable', 'string', 'max:160'],
            'ingredients.*.optional' => ['required', 'boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:40'],
            'steps.*.instruction' => ['required', 'string', 'min:5', 'max:2000'],
            'steps.*.duration_minutes' => ['present', 'nullable', 'integer', 'between:0,4320'],
        ])->validate();

        return $validated;
    }

    /**
     * Category slugs (in the locale) mapped to names.
     *
     * @return array<string, string>
     */
    private function categories(string $locale): array
    {
        return Category::query()
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->get()
            ->mapWithKeys(fn (Category $category): array => ($translation = $category->translation($locale))
                ? [$translation->slug => $translation->name]
                : [])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function tags(string $locale): array
    {
        return Tag::query()
            ->with(['translations' => fn ($query) => $query->where('locale', $locale)])
            ->get()
            ->mapWithKeys(fn (Tag $tag): array => ($translation = $tag->translation($locale))
                ? [$translation->slug => $translation->name]
                : [])
            ->all();
    }

    /**
     * @param  list<string>  $categories
     * @param  list<string>  $tags
     * @return array<string, mixed>
     */
    private function schema(array $categories, array $tags): array
    {
        $string = ['type' => 'string'];

        return StrictSchema::object([
            'title' => $string,
            'summary' => $string,
            'intro' => $string,
            'tips' => $string,
            'difficulty' => ['type' => 'string', 'enum' => array_column(Difficulty::cases(), 'value')],
            'prep_minutes' => ['type' => 'integer'],
            'cook_minutes' => ['type' => 'integer'],
            'rest_minutes' => ['type' => 'integer'],
            'servings' => ['type' => 'integer'],
            'category' => ['type' => 'string', 'enum' => [...$categories, '']],
            'tags' => ['type' => 'array', 'items' => $tags === [] ? $string : ['type' => 'string', 'enum' => $tags]],
            'ingredients' => ['type' => 'array', 'items' => StrictSchema::object([
                'name' => $string,
                'plural_name' => $string,
                'quantity' => ['type' => ['number', 'null']],
                'unit' => ['type' => ['string', 'null'], 'enum' => [...array_column(Unit::cases(), 'value'), null]],
                'note' => $string,
                'optional' => ['type' => 'boolean'],
            ])],
            'steps' => ['type' => 'array', 'items' => StrictSchema::object([
                'instruction' => $string,
                'duration_minutes' => ['type' => ['integer', 'null']],
            ])],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function fake(string $theme, ?string $category): array
    {
        $title = Str::ucfirst(Str::limit(trim($theme), 90, ''));

        return [
            'title' => $title,
            'summary' => "Une recette simulée autour du thème « {$title} », pour le développement.",
            'intro' => 'Texte d’introduction simulé : aucune donnée réelle, généré sans appel au fournisseur.',
            'tips' => 'Goûtez et rectifiez l’assaisonnement avant de servir.',
            'difficulty' => Difficulty::Easy->value,
            'prep_minutes' => 15,
            'cook_minutes' => 30,
            'rest_minutes' => 0,
            'servings' => 4,
            'category' => $category ?? '',
            'tags' => [],
            'ingredients' => [
                ['name' => 'tomate', 'plural_name' => 'tomates', 'quantity' => 4, 'unit' => null, 'note' => 'bien mûres', 'optional' => false],
                ['name' => 'oignon', 'plural_name' => 'oignons', 'quantity' => 1, 'unit' => null, 'note' => '', 'optional' => false],
                ['name' => 'huile d’olive', 'plural_name' => '', 'quantity' => 2, 'unit' => Unit::Tablespoon->value, 'note' => '', 'optional' => false],
                ['name' => 'basilic', 'plural_name' => '', 'quantity' => 1, 'unit' => Unit::Bunch->value, 'note' => '', 'optional' => true],
            ],
            'steps' => [
                ['instruction' => 'Épluchez et émincez l’oignon, coupez les tomates en dés.', 'duration_minutes' => 10],
                ['instruction' => 'Faites revenir l’oignon dans l’huile d’olive à feu moyen.', 'duration_minutes' => 5],
                ['instruction' => 'Ajoutez les tomates, salez, poivrez et laissez mijoter à couvert.', 'duration_minutes' => 25],
                ['instruction' => 'Parsemez de basilic ciselé au moment de servir.', 'duration_minutes' => null],
            ],
        ];
    }
}

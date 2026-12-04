<?php

namespace App\Http\Requests;

use App\Actions\Recipes\RecipeInput;
use App\Enums\Difficulty;
use App\Enums\Unit;
use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Recipe content written in one locale. Quantities, units and durations are
 * shared by every translation of the recipe.
 */
class SaveRecipeRequest extends FormRequest
{
    /**
     * Authorization is enforced by RecipePolicy in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in(app(Localizer::class)->codes())],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'summary' => ['required', 'string', 'min:10', 'max:300'],
            'intro' => ['nullable', 'string', 'max:5000'],
            'tips' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'prep_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'cook_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'rest_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
            'servings' => ['required', 'integer', 'min:1', 'max:50'],
            'tags' => ['array', 'max:12'],
            'tags.*' => ['integer', 'distinct', Rule::exists('tags', 'id')],
            'ingredients' => ['required', 'array', 'min:1', 'max:60'],
            'ingredients.*.id' => ['nullable', 'integer'],
            'ingredients.*.ingredient_id' => ['required', 'integer', Rule::exists('ingredients', 'id')],
            'ingredients.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'ingredients.*.unit' => ['nullable', Rule::enum(Unit::class)],
            'ingredients.*.note' => ['nullable', 'string', 'max:160'],
            'ingredients.*.is_optional' => ['boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:40'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.instruction' => ['required', 'string', 'min:3', 'max:2000'],
            'steps.*.duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ];
    }

    public function toInput(): RecipeInput
    {
        $nullableInt = fn (mixed $value): ?int => $value === null || $value === '' ? null : (int) $value;
        $nullableString = fn (mixed $value): ?string => blank($value) ? null : trim((string) $value);

        return new RecipeInput(
            locale: $this->string('locale')->toString(),
            title: $this->string('title')->trim()->toString(),
            summary: $this->string('summary')->trim()->toString(),
            intro: $nullableString($this->input('intro')),
            tips: $nullableString($this->input('tips')),
            categoryId: $nullableInt($this->input('category_id')),
            difficulty: $this->enum('difficulty', Difficulty::class) ?? Difficulty::Easy,
            prepMinutes: $this->integer('prep_minutes'),
            cookMinutes: $this->integer('cook_minutes'),
            restMinutes: $this->integer('rest_minutes'),
            servings: $this->integer('servings'),
            tags: array_values(array_map(intval(...), $this->array('tags'))),
            ingredients: array_values(array_map(fn (array $line): array => [
                'id' => $nullableInt($line['id'] ?? null),
                'ingredient_id' => (int) $line['ingredient_id'],
                'quantity' => isset($line['quantity']) && $line['quantity'] !== '' ? (string) $line['quantity'] : null,
                'unit' => isset($line['unit']) ? Unit::tryFrom((string) $line['unit']) : null,
                'note' => $nullableString($line['note'] ?? null),
                'is_optional' => (bool) ($line['is_optional'] ?? false),
            ], $this->array('ingredients'))),
            steps: array_values(array_map(fn (array $step): array => [
                'id' => $nullableInt($step['id'] ?? null),
                'instruction' => trim((string) $step['instruction']),
                'duration_minutes' => $nullableInt($step['duration_minutes'] ?? null),
            ], $this->array('steps'))),
        );
    }
}

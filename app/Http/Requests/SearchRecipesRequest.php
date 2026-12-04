<?php

namespace App\Http\Requests;

use App\Enums\Difficulty;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search parameters. Invalid values are ignored rather than reported: the
 * page is reached by links and crawlers as much as by the form.
 */
class SearchRecipesRequest extends FormRequest
{
    public const MAX_MINUTES = [15, 30, 60, 120];

    public const SORTS = ['relevance', 'recent', 'rating', 'quickest'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:140'],
            'tag' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'time' => ['nullable', 'integer', Rule::in(self::MAX_MINUTES)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * Keeps only the valid parameters instead of redirecting with errors.
     */
    protected function failedValidation(Validator $validator): void
    {
        $this->replace(collect($this->query())->except($validator->errors()->keys())->all());
    }

    /**
     * @return array{q: string, category: string|null, tag: string|null, difficulty: Difficulty|null, time: int|null, sort: string}
     */
    public function filters(): array
    {
        $query = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $this->query('q', ''))));
        $sort = (string) $this->query('sort', '');

        return [
            'q' => mb_substr($query, 0, 100),
            'category' => $this->filled('category') ? (string) $this->query('category') : null,
            'tag' => $this->filled('tag') ? (string) $this->query('tag') : null,
            'difficulty' => Difficulty::tryFrom((string) $this->query('difficulty', '')),
            'time' => in_array((int) $this->query('time'), self::MAX_MINUTES, true) ? (int) $this->query('time') : null,
            'sort' => in_array($sort, self::SORTS, true) ? $sort : ($query === '' ? 'recent' : 'relevance'),
        ];
    }
}

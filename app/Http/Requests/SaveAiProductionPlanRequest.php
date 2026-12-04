<?php

namespace App\Http\Requests;

use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAiProductionPlanRequest extends FormRequest
{
    /**
     * Authorization is enforced by the manage-ai gate in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * One theme per line in the form.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('themes'))) {
            $this->merge([
                'themes' => array_values(array_filter(array_map('trim', preg_split('/\R/', $this->input('themes')) ?: []))),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $locales = app(Localizer::class)->codes();

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'is_active' => ['boolean'],
            'recipes_per_run' => ['required', 'integer', 'between:1,20'],
            'source_locale' => ['required', 'string', Rule::in($locales)],
            'locales' => ['array'],
            'locales.*' => ['string', 'distinct', Rule::in($locales)],
            'themes' => ['required', 'array', 'min:1', 'max:200'],
            'themes.*' => ['string', 'min:3', 'max:200'],
            'auto_publish' => ['boolean'],
            'with_image' => ['boolean'],
        ];
    }
}

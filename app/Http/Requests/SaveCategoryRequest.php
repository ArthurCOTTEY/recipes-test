<?php

namespace App\Http\Requests;

use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveCategoryRequest extends FormRequest
{
    /**
     * Authorized by the manage-content gate in the controller.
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
        $localizer = app(Localizer::class);
        $rules = [
            'position' => ['required', 'integer', 'min:0', 'max:9999'],
            'translations' => ['required', 'array:'.implode(',', $localizer->codes())],
        ];

        foreach ($localizer->codes() as $locale) {
            $rules["translations.{$locale}"] = ['nullable', 'array:name,description'];
            $rules["translations.{$locale}.name"] = [$locale === $localizer->default() ? 'required' : 'nullable', 'string', 'max:120'];
            $rules["translations.{$locale}.description"] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }
}

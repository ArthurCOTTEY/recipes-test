<?php

namespace App\Http\Requests;

use App\Enums\Unit;
use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveIngredientRequest extends FormRequest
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
            'default_unit' => ['nullable', Rule::enum(Unit::class)],
            'translations' => ['required', 'array:'.implode(',', $localizer->codes())],
        ];

        foreach ($localizer->codes() as $locale) {
            $rules["translations.{$locale}"] = ['nullable', 'array:name,plural_name'];
            $rules["translations.{$locale}.name"] = ['nullable', 'required_with:translations.'.$locale.'.plural_name', 'string', 'max:120'];
            $rules["translations.{$locale}.plural_name"] = ['nullable', 'string', 'max:120'];
        }

        return $rules;
    }

    /**
     * At least one language must name the ingredient.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                $named = collect((array) $this->input('translations'))
                    ->contains(fn ($translation): bool => is_array($translation) && filled($translation['name'] ?? null));

                if (! $named) {
                    $validator->errors()->add('translations', __('validation.required', ['attribute' => 'name']));
                }
            },
        ];
    }
}

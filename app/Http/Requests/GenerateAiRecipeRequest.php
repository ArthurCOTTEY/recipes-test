<?php

namespace App\Http\Requests;

use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateAiRecipeRequest extends FormRequest
{
    /**
     * Authorization is enforced by the manage-ai gate in the controller.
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
        $locales = app(Localizer::class)->codes();

        return [
            'theme' => ['required', 'string', 'min:3', 'max:200'],
            'locale' => ['required', 'string', Rule::in($locales)],
            'locales' => ['array'],
            'locales.*' => ['string', 'distinct', Rule::in($locales)],
            'with_image' => ['boolean'],
            'auto_publish' => ['boolean'],
        ];
    }
}

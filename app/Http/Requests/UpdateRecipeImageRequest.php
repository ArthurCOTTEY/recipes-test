<?php

namespace App\Http\Requests;

use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecipeImageRequest extends FormRequest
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
            'alt' => ['nullable', 'string', 'max:160'],
            'locale' => ['required', 'string', Rule::in(app(Localizer::class)->codes())],
            'is_cover' => ['boolean'],
        ];
    }
}

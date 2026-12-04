<?php

namespace App\Http\Requests;

use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecipeAiActionRequest extends FormRequest
{
    /**
     * Authorization is enforced by the manage-ai gate and RecipePolicy in the controller.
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
            'action' => ['required', Rule::in(['translate', 'seo', 'enrich', 'image'])],
            'locale' => ['required_unless:action,image', 'nullable', 'string', Rule::in(app(Localizer::class)->codes())],
        ];
    }
}

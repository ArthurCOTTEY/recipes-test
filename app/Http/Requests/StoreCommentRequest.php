<?php

namespace App\Http\Requests;

use App\Enums\CommentStatus;
use App\Models\Recipe;
use App\Services\Localization\Localizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommentRequest extends FormRequest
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
        $recipe = $this->route('recipe');

        return [
            'body' => ['required', 'string', 'min:2', 'max:2000'],
            'locale' => ['required', 'string', Rule::in(app(Localizer::class)->codes())],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('comments', 'id')
                    ->where('recipe_id', $recipe instanceof Recipe ? $recipe->id : 0)
                    ->where('status', CommentStatus::Visible->value)
                    ->whereNull('deleted_at'),
            ],
        ];
    }
}

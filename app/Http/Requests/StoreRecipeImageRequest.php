<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use App\Services\Localization\Localizer;
use App\Services\Media\ImageEncoder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRecipeImageRequest extends FormRequest
{
    /**
     * Maximum number of photos per recipe.
     */
    public const MAX_IMAGES = 12;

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
        $maxSide = ImageEncoder::MAX_SIDE;

        return [
            'image' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:8192',
                "dimensions:min_width=600,min_height=400,max_width={$maxSide},max_height={$maxSide}",
            ],
            'alt' => ['nullable', 'string', 'max:160'],
            'locale' => ['required', 'string', Rule::in(app(Localizer::class)->codes())],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $recipe = $this->route('recipe');

                if ($recipe instanceof Recipe && $recipe->images()->count() >= self::MAX_IMAGES) {
                    $validator->errors()->add('image', __('editor.images.limit', ['max' => self::MAX_IMAGES]));
                }
            },
        ];
    }
}

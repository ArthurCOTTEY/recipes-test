<?php

namespace App\Jobs\Ai;

use App\Jobs\ProcessRecipeImage;
use App\Models\RecipeTranslation;
use App\Services\Ai\AiGateway;
use App\Services\Ai\Data\ImageRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An editorial photo of the dish; re-encoded into WebP variants like uploads.
 */
class GenerateRecipeImage extends AiJob
{
    public const PROMPT_VERSION = 'image-v1';

    protected function run(AiGateway $gateway): void
    {
        $recipe = $this->recipe()->load('translations');
        /** @var RecipeTranslation $source */
        $source = $recipe->translationOrFallback($recipe->original_locale);

        $prompt = "Editorial food photograph of the finished dish \"{$source->title}\": {$source->summary} "
            .'Served on a rustic plate on a warm wooden table, soft natural daylight, shallow depth of field, '
            .'appetising and realistic. No people, no hands, no text, no logo, no watermark.';

        $result = $gateway->image($this->generation, new ImageRequest(
            prompt: $prompt,
            size: '1536x1024',
            quality: (string) config('ai.openai.image_quality'),
        ));

        $path = 'recipe-uploads/'.Str::random(40);
        Storage::disk('local')->put($path, $result->bytes);

        $image = DB::transaction(function () use ($recipe, $path) {
            $image = $recipe->images()->create([
                'disk' => 'local',
                'path' => $path,
                'source' => 'ai',
                'position' => (int) $recipe->images()->max('position') + 1,
                'is_cover' => ! $recipe->images()->where('is_cover', true)->exists(),
            ]);

            foreach ($recipe->translations as $translation) {
                $image->translations()->create(['locale' => $translation->locale, 'alt' => Str::limit($translation->title, 190)]);
            }

            return $image;
        });

        ProcessRecipeImage::dispatch($image);
    }
}

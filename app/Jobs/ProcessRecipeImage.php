<?php

namespace App\Jobs;

use App\Models\RecipeImage;
use App\Services\Media\ImageEncoder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Turns a private original upload into public WebP variants, then deletes
 * the original. An image that cannot be decoded is removed.
 */
class ProcessRecipeImage implements ShouldQueue
{
    use Queueable;

    /**
     * Widths of the generated variants (the largest is the reference image).
     *
     * @var list<int>
     */
    public const WIDTHS = [480, 960, 1600];

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public RecipeImage $image)
    {
        $this->onQueue('images');
    }

    public function handle(ImageEncoder $encoder): void
    {
        $image = $this->image;

        if ($image->isProcessed()) {
            return;
        }

        $original = Storage::disk($image->disk)->get($image->path);

        if ($original === null) {
            $image->delete();

            return;
        }

        try {
            $variants = $encoder->webpVariants($original, self::WIDTHS);
        } catch (RuntimeException) {
            Storage::disk($image->disk)->delete($image->path);
            $image->delete();

            return;
        }

        $directory = 'recipes/'.$image->recipe_id;
        $name = Str::random(32);
        $stored = [];

        foreach ($variants as $variant) {
            $path = "{$directory}/{$name}-{$variant['width']}.webp";
            Storage::disk('public')->put($path, $variant['contents'], 'public');
            $stored[] = ['width' => $variant['width'], 'height' => $variant['height'], 'path' => $path];
        }

        if ($stored === []) {
            throw new RuntimeException('No image variant was produced.');
        }

        $largest = $stored[array_key_last($stored)];
        $originalDisk = $image->disk;
        $originalPath = $image->path;

        $image->forceFill([
            'disk' => 'public',
            'path' => $largest['path'],
            'width' => $largest['width'],
            'height' => $largest['height'],
            'variants' => $stored,
            'processed_at' => now(),
        ])->save();

        Storage::disk($originalDisk)->delete($originalPath);
    }
}

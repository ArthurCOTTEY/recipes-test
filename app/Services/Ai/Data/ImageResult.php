<?php

namespace App\Services\Ai\Data;

final readonly class ImageResult
{
    /**
     * @param  string  $bytes  Raw image file contents.
     */
    public function __construct(
        public string $bytes,
        public string $model,
        public int $inputTokens = 0,
        public int $outputTokens = 0,
    ) {}
}

<?php

namespace App\Services\Ai\Data;

final readonly class ImageRequest
{
    public function __construct(
        public string $prompt,
        public string $size = '1536x1024',
        public string $quality = 'medium',
    ) {}
}

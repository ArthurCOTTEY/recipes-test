<?php

namespace App\Services\Ai\Data;

final readonly class StructuredResult
{
    /**
     * @param  array<string, mixed>  $data  Decoded JSON output (still untrusted: validate before use).
     */
    public function __construct(
        public array $data,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $cachedInputTokens = 0,
    ) {}
}

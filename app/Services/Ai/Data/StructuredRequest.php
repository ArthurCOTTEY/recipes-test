<?php

namespace App\Services\Ai\Data;

/**
 * A structured (JSON schema) text generation.
 */
final readonly class StructuredRequest
{
    /**
     * @param  array<string, mixed>  $schema  Strict JSON schema of the expected output.
     * @param  array<string, mixed>  $fakeOutput  Deterministic output returned by the fake provider.
     */
    public function __construct(
        public string $schemaName,
        public array $schema,
        public string $instructions,
        public string $input,
        public int $maxOutputTokens,
        public array $fakeOutput,
    ) {}
}

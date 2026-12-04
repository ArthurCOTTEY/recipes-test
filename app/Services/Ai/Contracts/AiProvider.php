<?php

namespace App\Services\Ai\Contracts;

use App\Services\Ai\Data\ImageRequest;
use App\Services\Ai\Data\ImageResult;
use App\Services\Ai\Data\StructuredRequest;
use App\Services\Ai\Data\StructuredResult;
use App\Services\Ai\Exceptions\AiProviderException;

/**
 * An AI vendor. Business code depends on this contract only.
 */
interface AiProvider
{
    /**
     * Short identifier stored on every generation (e.g. "openai", "fake").
     */
    public function name(): string;

    /**
     * Why the provider cannot be called right now, or null when it can.
     */
    public function unavailableReason(): ?string;

    /**
     * Model used for text generations.
     */
    public function textModel(): string;

    /**
     * Model used for image generations.
     */
    public function imageModel(): string;

    /**
     * JSON output constrained by a JSON schema.
     *
     * @throws AiProviderException
     */
    public function structured(StructuredRequest $request): StructuredResult;

    /**
     * One image.
     *
     * @throws AiProviderException
     */
    public function image(ImageRequest $request): ImageResult;
}

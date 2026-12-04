<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/**
 * The provider could not return a usable answer.
 */
class AiProviderException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $retryable = false)
    {
        parent::__construct($message);
    }
}

<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/**
 * The real provider is disabled (no API key or no budget configured).
 */
class AiUnavailableException extends RuntimeException {}

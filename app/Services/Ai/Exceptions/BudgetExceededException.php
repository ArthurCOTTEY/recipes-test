<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/**
 * The call would exceed the daily or monthly AI budget.
 */
class BudgetExceededException extends RuntimeException {}

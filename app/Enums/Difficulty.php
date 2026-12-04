<?php

namespace App\Enums;

enum Difficulty: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';

    /**
     * Schema.org-friendly English label (not displayed to users).
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }
}

<?php

namespace App\Enums;

enum UserRole: string
{
    case Member = 'member';
    case Moderator = 'moderator';
    case Editor = 'editor';
    case Admin = 'admin';

    /**
     * Position of the role in the hierarchy (higher means more privileges).
     */
    public function rank(): int
    {
        return match ($this) {
            self::Member => 0,
            self::Moderator => 1,
            self::Editor => 2,
            self::Admin => 3,
        };
    }

    public function isAtLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }
}

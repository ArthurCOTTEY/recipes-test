<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isBanned() ? false : null;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->hasRole(UserRole::Moderator);
    }

    public function moderate(User $user, Comment $comment): bool
    {
        return $user->hasRole(UserRole::Moderator);
    }
}

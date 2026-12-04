<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/**
 * Back-office user management. Nobody acts on their own account here;
 * roles are an administrator decision, bans follow the role hierarchy.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasRole(UserRole::Moderator) && ! $actor->isBanned();
    }

    public function changeRole(User $actor, User $user): bool
    {
        return $actor->isAdmin() && ! $actor->is($user);
    }

    public function ban(User $actor, User $user): bool
    {
        return $this->viewAny($actor)
            && ! $actor->is($user)
            && $actor->role->rank() > $user->role->rank();
    }
}

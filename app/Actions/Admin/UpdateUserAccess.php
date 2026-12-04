<?php

namespace App\Actions\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Changes a user's role and/or ban state, and leaves an audit trail.
 */
class UpdateUserAccess
{
    public function handle(User $user, User $actor, ?UserRole $role = null, ?bool $banned = null): User
    {
        $changes = [];

        if ($role !== null && $role !== $user->role) {
            $changes['role'] = [$user->role->value, $role->value];
            $user->role = $role;
        }

        if ($banned !== null && $banned !== $user->isBanned()) {
            $changes['banned'] = [$user->isBanned(), $banned];
            $user->banned_at = $banned ? now() : null;
        }

        if ($changes === []) {
            return $user;
        }

        $user->save();

        Log::info('User access changed', [
            'user_id' => $user->id,
            'actor_id' => $actor->id,
            'changes' => $changes,
        ]);

        return $user;
    }
}

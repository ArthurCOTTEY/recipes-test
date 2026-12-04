<?php

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function view(?User $user, Collection $collection): bool
    {
        return $collection->is_public || $collection->user_id === $user?->id;
    }

    public function create(User $user): bool
    {
        return ! $user->isBanned();
    }

    public function update(User $user, Collection $collection): bool
    {
        return $collection->user_id === $user->id && ! $user->isBanned();
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $collection->user_id === $user->id;
    }
}

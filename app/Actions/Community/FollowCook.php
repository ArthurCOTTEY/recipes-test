<?php

namespace App\Actions\Community;

use App\Models\User;

class FollowCook
{
    public function handle(User $follower, User $cook, bool $follow): void
    {
        if ($follow) {
            $follower->following()->syncWithoutDetaching([$cook->id => ['created_at' => now()]]);
        } else {
            $follower->following()->detach($cook->id);
        }
    }
}

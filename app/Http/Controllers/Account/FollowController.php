<?php

namespace App\Http\Controllers\Account;

use App\Actions\Community\FollowCook;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function store(Request $request, User $user, FollowCook $followCook): RedirectResponse
    {
        $follower = $request->user();
        abort_if($follower->is($user) || $follower->isBanned() || $user->isBanned(), 403);

        $followCook->handle($follower, $user, true);

        return back();
    }

    public function destroy(Request $request, User $user, FollowCook $followCook): RedirectResponse
    {
        $followCook->handle($request->user(), $user, false);

        return back();
    }
}

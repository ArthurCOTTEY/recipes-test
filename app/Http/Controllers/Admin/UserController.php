<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\UpdateUserAccess;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Members list with role changes (administrators) and bans (staff, down the hierarchy).
 */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $search = trim((string) $request->query('q'));
        $role = UserRole::tryFrom((string) $request->query('role'));
        $bannedOnly = $request->query('status') === 'banned';
        $showEmail = $actor?->isAdmin() ?? false;

        $users = User::query()
            ->withCount('recipes')
            ->when($search !== '', function (Builder $query) use ($search, $showEmail): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->when($showEmail, fn (Builder $byEmail) => $byEmail->orWhere('email', 'like', $like)));
            })
            ->when($role, fn (Builder $query) => $query->where('role', $role))
            ->when($bannedOnly, fn (Builder $query) => $query->whereNotNull('banned_at'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'filters' => ['q' => $search, 'role' => $role?->value, 'status' => $bannedOnly ? 'banned' : null],
            'roles' => array_column(UserRole::cases(), 'value'),
            'users' => JsonResource::collection($users->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $showEmail ? $user->email : null,
                'role' => $user->role->value,
                'recipesCount' => $user->recipes_count,
                'createdAt' => $user->created_at?->toIso8601String(),
                'bannedAt' => $user->banned_at?->toIso8601String(),
                'can' => [
                    'changeRole' => $actor?->can('changeRole', $user) ?? false,
                    'ban' => $actor?->can('ban', $user) ?? false,
                ],
            ])),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAccess $access): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        abort_if($actor === null, 403);

        $role = $request->has('role') ? UserRole::from($request->string('role')->toString()) : null;
        $banned = $request->has('banned') ? $request->boolean('banned') : null;

        if ($role !== null) {
            Gate::authorize('changeRole', $user);
        }

        if ($banned !== null) {
            Gate::authorize('ban', $user);
        }

        $access->handle($user, $actor, $role, $banned);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('admin.users.updated')]);

        return back();
    }
}

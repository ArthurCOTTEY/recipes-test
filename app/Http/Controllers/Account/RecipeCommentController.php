<?php

namespace App\Http\Controllers\Account;

use App\Actions\Community\ModerateComment;
use App\Actions\Community\PostComment;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class RecipeCommentController extends Controller
{
    public function store(StoreCommentRequest $request, Recipe $recipe, PostComment $postComment): RedirectResponse
    {
        Gate::authorize('interact', $recipe);

        $user = $request->user();
        $parentId = $request->integer('parent_id');

        $postComment->handle(
            $user,
            $recipe,
            $request->string('body')->trim()->toString(),
            $request->string('locale')->toString(),
            $parentId > 0 ? Comment::query()->findOrFail($parentId) : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('comments.posted')]);

        return back();
    }

    public function destroy(Comment $comment, ModerateComment $moderateComment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $moderateComment->delete($comment);

        return back();
    }
}

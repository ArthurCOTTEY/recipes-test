<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Community\ModerateComment;
use App\Enums\CommentStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\RecipeTranslation;
use App\Services\Localization\Localizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Latest comments, with the ability to hide or show them again.
 */
class CommentModerationController extends Controller
{
    public function index(Request $request, Localizer $localizer): Response
    {
        Gate::authorize('moderate-content');

        $status = $request->query('status');
        $status = is_string($status) ? CommentStatus::tryFrom($status) : null;

        $comments = Comment::query()
            ->with(['author', 'recipe.translations'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('admin/comments/index', [
            'filter' => $status?->value,
            'comments' => JsonResource::collection($comments->through(function (Comment $comment) use ($localizer): array {
                /** @var RecipeTranslation|null $translation */
                $translation = $comment->recipe->translation($comment->locale)
                    ?? $comment->recipe->translation($comment->recipe->original_locale);

                return [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'locale' => $comment->locale,
                    'status' => $comment->status->value,
                    'createdAt' => $comment->created_at?->toIso8601String(),
                    'author' => $comment->author->name,
                    'recipe' => [
                        'title' => $translation?->title,
                        'url' => $translation && $comment->recipe->isPublished()
                            ? $localizer->route('recipes.show', ['slug' => $translation->slug], $translation->locale, absolute: false)
                            : null,
                    ],
                ];
            })),
        ]);
    }

    public function update(Request $request, Comment $comment, ModerateComment $moderateComment): RedirectResponse
    {
        Gate::authorize('moderate', $comment);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(CommentStatus::class)],
        ]);

        $moderateComment->setStatus($comment, CommentStatus::from($validated['status']), $request->user());

        return back();
    }
}

<?php

namespace App\Services\Community;

use App\Models\Collection;
use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Localization\Localizer;

/**
 * Community props of the recipe page: public comments (rendered on the
 * server for every visitor) and the signed-in member's own state.
 */
class RecipeCommunityData
{
    /**
     * Maximum number of top-level comments shown on a recipe page.
     */
    public const COMMENTS_LIMIT = 50;

    public function __construct(private Localizer $localizer) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function comments(Recipe $recipe, ?User $viewer): array
    {
        $comments = $recipe->comments()
            ->visible()
            ->whereNull('parent_id')
            ->with([
                'author',
                'replies' => fn ($replies) => $replies->visible(),
                'replies.author',
            ])
            ->latest()
            ->limit(self::COMMENTS_LIMIT)
            ->get();

        return $comments->map(fn (Comment $comment): array => [
            ...$this->comment($comment, $viewer),
            'replies' => $comment->replies
                ->map(fn (Comment $reply): array => $this->comment($reply, $viewer))
                ->values()->all(),
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function viewer(Recipe $recipe, ?User $viewer): ?array
    {
        if ($viewer === null) {
            return null;
        }

        return [
            'rating' => $recipe->ratings()->where('user_id', $viewer->id)->value('value'),
            'isFavorite' => $recipe->favoritedBy()->whereKey($viewer->id)->exists(),
            'canRate' => $viewer->can('rate', $recipe),
            'canInteract' => $viewer->can('interact', $recipe),
            'collections' => $viewer->collections()
                ->withExists(['recipes as contains_recipe' => fn ($query) => $query->whereKey($recipe->id)])
                ->orderBy('name')
                ->get()
                ->map(fn (Collection $collection): array => [
                    'id' => $collection->id,
                    'name' => $collection->name,
                    'containsRecipe' => (bool) $collection->getAttribute('contains_recipe'),
                ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function comment(Comment $comment, ?User $viewer): array
    {
        return [
            'id' => $comment->id,
            'body' => $comment->body,
            'locale' => $comment->locale,
            'createdAt' => $comment->created_at?->toIso8601String(),
            'author' => [
                'name' => $comment->author->name,
                'url' => $comment->author->username
                    ? $this->localizer->route('cooks.show', ['username' => $comment->author->username], absolute: false)
                    : null,
            ],
            'can' => [
                'delete' => (bool) $viewer?->can('delete', $comment),
                'moderate' => (bool) $viewer?->can('moderate', $comment),
            ],
        ];
    }
}

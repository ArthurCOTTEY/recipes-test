<?php

namespace App\Actions\Community;

use App\Models\Comment;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Recipes\RecipeStats;

/**
 * Publishes a plain-text comment, or a reply. Replies to a reply are attached
 * to its top-level comment (one level of replies).
 */
class PostComment
{
    public function __construct(private RecipeStats $stats) {}

    public function handle(User $user, Recipe $recipe, string $body, string $locale, ?Comment $parent = null): Comment
    {
        $comment = $recipe->comments()->create([
            'user_id' => $user->id,
            'parent_id' => $parent === null ? null : ($parent->parent_id ?? $parent->id),
            'locale' => $locale,
            'body' => $body,
        ]);

        $this->stats->refresh($recipe);

        return $comment;
    }
}

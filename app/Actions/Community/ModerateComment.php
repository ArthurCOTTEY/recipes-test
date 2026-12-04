<?php

namespace App\Actions\Community;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\User;
use App\Services\Recipes\RecipeStats;

/**
 * Hides a comment from the public (or shows it again), keeping a trace of
 * the moderator; deletion removes it softly.
 */
class ModerateComment
{
    public function __construct(private RecipeStats $stats) {}

    public function setStatus(Comment $comment, CommentStatus $status, User $moderator): void
    {
        $comment->forceFill([
            'status' => $status,
            'moderated_by' => $moderator->id,
            'moderated_at' => now(),
        ])->save();

        $this->stats->refresh($comment->recipe);
    }

    public function delete(Comment $comment): void
    {
        $comment->delete();

        $this->stats->refresh($comment->recipe);
    }
}

<?php

namespace App\Enums;

enum RecipeStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';

    /**
     * Statuses in which the author may still edit and submit the recipe.
     */
    public function isEditableByAuthor(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }
}

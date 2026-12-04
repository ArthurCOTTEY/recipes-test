<?php

namespace App\Policies;

use App\Enums\RecipeStatus;
use App\Enums\UserRole;
use App\Models\Recipe;
use App\Models\User;

/**
 * Authors edit their recipes until submission; moderators review submitted
 * recipes; editors may edit any recipe, including published ones.
 */
class RecipePolicy
{
    public function before(User $user): ?bool
    {
        return $user->isBanned() ? false : null;
    }

    public function view(User $user, Recipe $recipe): bool
    {
        return $this->owns($user, $recipe) || $user->hasRole(UserRole::Moderator);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Recipe $recipe): bool
    {
        return $user->hasRole(UserRole::Editor)
            || ($this->owns($user, $recipe) && $recipe->status->isEditableByAuthor());
    }

    public function delete(User $user, Recipe $recipe): bool
    {
        return $user->hasRole(UserRole::Editor)
            || ($this->owns($user, $recipe) && $recipe->status !== RecipeStatus::Published);
    }

    public function submit(User $user, Recipe $recipe): bool
    {
        return $this->owns($user, $recipe) && $recipe->status->isEditableByAuthor();
    }

    public function review(User $user, Recipe $recipe): bool
    {
        return $user->hasRole(UserRole::Moderator) && $recipe->status === RecipeStatus::PendingReview;
    }

    /**
     * Rate, comment or favorite: published recipes only, and never one's own
     * rating (no self-promotion).
     */
    public function rate(User $user, Recipe $recipe): bool
    {
        return $recipe->isPublished() && ! $this->owns($user, $recipe);
    }

    public function interact(User $user, Recipe $recipe): bool
    {
        return $recipe->isPublished();
    }

    private function owns(User $user, Recipe $recipe): bool
    {
        return $recipe->user_id === $user->id;
    }
}

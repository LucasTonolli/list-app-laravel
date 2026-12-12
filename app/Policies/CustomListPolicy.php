<?php

namespace App\Policies;

use App\Models\CustomList;
use App\Models\User;


class CustomListPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CustomList $customList): bool
    {
        return $this->isCustomListMember($user, $customList);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CustomList $customList): bool
    {
        return $user->uuid === $customList->owner_uuid;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CustomList $customList): bool
    {
        return $customList->owner_uuid === $user->uuid;
    }

    public function updateItems(User $user, CustomList $customList): bool
    {
        return $this->isCustomListMember($user, $customList);
    }

    public function shareList(User $user, CustomList $customList): bool
    {
        return $customList->owner_uuid === $user->uuid;
    }

    public function viewMembers(User $user, CustomList $customList): bool
    {
        return $this->isCustomListMember($user, $customList);
    }

    public function manageMembers(User $user, CustomList $customList): bool
    {
        return $customList->owner_uuid === $user->uuid;
    }

    public function leave(User $user, CustomList $customList): bool
    {
        return $this->isCustomListMember($user, $customList);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, CustomList $customList): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, CustomList $customList): bool
    {
        return false;
    }

    private function isCustomListMember(User $user, CustomList $customList): bool
    {
        return $customList->sharedWith()->where('user_uuid', $user->uuid)->exists();
    }
}

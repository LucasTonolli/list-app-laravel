<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\OwnerCannotLeaveException;
use App\Models\CustomList;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

final class ListMemberService
{
    public function getMembers(CustomList $list): Collection
    {
        return $list->sharedWith()->get();
    }

    public function remove(CustomList $list, string $userUuid): void
    {
        if ($userUuid === $list->owner_uuid) {
            throw new OwnerCannotLeaveException();
        }

        if ($list->sharedWith()->detach($userUuid) === 0) {
            throw (new ModelNotFoundException())->setModel(User::class, [$userUuid]);
        }
    }

    public function leave(CustomList $list, User $user): void
    {
        if ($user->uuid === $list->owner_uuid) {
            throw new OwnerCannotLeaveException();
        }

        $list->sharedWith()->detach($user->uuid);
    }
}

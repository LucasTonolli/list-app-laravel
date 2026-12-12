<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Roles;
use App\Models\CustomList;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CustomListService
{
    public function create(string $title, string $userUuid): CustomList
    {
        return DB::transaction(function () use ($title, $userUuid) {
            $list = CustomList::create([
                'title' => $title,
                'owner_uuid' => $userUuid,
            ]);

            $list->sharedWith()->attach(
                $userUuid,
                ['role' => Roles::Owner]
            );

            return $list;
        });
    }

    public function get(string $id): CustomList
    {
        return CustomList::with(['items', 'sharedWith'])->findOrFail($id);
    }

    public function getAll(User $user, ?string $filter = null): Collection
    {
        // BelongsToMany não é Conditionable: when() seria repassado ao Eloquent Builder
        // e wherePivot() deixaria de existir dentro do closure. Por isso o if explícito.
        $query = $user->lists();

        if ($filter === 'owned') {
            $query->wherePivot('role', Roles::Owner);
        } elseif ($filter === 'shared') {
            $query->wherePivot('role', Roles::Editor);
        }

        return $query->withCount(['items', 'sharedWith'])->get();
    }

    public function delete(CustomList $list): bool
    {
        return (bool) $list->delete();
    }

    public function update(CustomList $list, string $title): bool
    {
        return (bool) $list->update([
            'title' => $title,
        ]);
    }
}

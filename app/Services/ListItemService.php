<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CustomList;
use App\Models\ListItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ListItemService
{
    public function add(CustomList $list, string $name, ?string $description = null): ListItem
    {
        return DB::transaction(function () use ($list, $name, $description) {
            $item = $list->items()->create([
                'name' => $name,
                'description' => $description,
                'completed' => false,
                'version' => 1,
            ]);

            return $item;
        });
    }

    public function bulkAdd(CustomList $list, array $items): Collection
    {
        return DB::transaction(function () use ($list, $items) {

            $data = collect($items)->map(function ($itemData) {
                return [
                    'name' => $itemData['name'],
                    'completed' => false,
                    'version' => 1,
                ];
            })->toArray();

            $createdItems = $list->items()->createManyQuietly($data);

            return $createdItems;
        });
    }

    public function toggle(ListItem $item): bool
    {
        return (bool) $item->update([
            'completed' => ! $item->completed,
            'version' => $item->version + 1,
        ]);
    }

    /**
     * Volta todos os itens concluídos para pendente em um único UPDATE.
     * Incrementa a versão só dos afetados, como toggle(), para manter o optimistic locking.
     */
    public function uncheckAll(CustomList $list): int
    {
        return $list->items()
            ->where('completed', true)
            ->increment('version', 1, ['completed' => false]);
    }

    public function deleteCompleted(CustomList $list): int
    {
        return $list->items()->where('completed', true)->delete();
    }

    public function delete(ListItem $item): bool
    {
        return (bool) $item->delete();
    }

    public function update(ListItem $item, string $name, ?string $description, int $version): bool
    {
        $updated = ListItem::where('uuid', $item->uuid)
            ->where('version', $version)
            ->update([
                'name' => $name,
                'description' => $description,
                'version' => $version + 1,
            ]);
        if (! $updated) {
            throw new \App\Exceptions\ItemVersionMismatchException('Item version mismatch', 409);
        }

        $item->refresh();

        return (bool) $updated;
    }
}

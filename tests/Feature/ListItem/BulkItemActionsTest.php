<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Item Bulk Actions', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);

        $this->done1 = $this->list->items()->create(['name' => 'Leite', 'completed' => true, 'version' => 2]);
        $this->done2 = $this->list->items()->create(['name' => 'Pão', 'completed' => true, 'version' => 5]);
        $this->pending = $this->list->items()->create(['name' => 'Café', 'completed' => false, 'version' => 1]);

        $otherOwner = User::factory()->create();
        $this->otherList = CustomList::factory()->create(['owner_uuid' => $otherOwner->uuid]);
        $this->otherDone = $this->otherList->items()->create(['name' => 'Outro', 'completed' => true, 'version' => 1]);
    });

    describe('uncheck all', function (): void {

        it('unchecks only completed items and returns all items', function () {
            $response = $this->actingAs($this->owner)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all");

            $response->assertStatus(200)
                ->assertJsonPath('unchecked', 2)
                ->assertJsonCount(3, 'items');

            expect(collect($response->json('items'))->pluck('completed')->unique()->all())->toBe([false]);
            $this->assertDatabaseCount('list_items', 4);
        });

        it('increments the version only of affected items', function () {
            $this->actingAs($this->owner)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all");

            expect($this->done1->fresh()->version)->toBe(3)
                ->and($this->done2->fresh()->version)->toBe(6)
                ->and($this->pending->fresh()->version)->toBe(1);
        });

        it('does not touch items from other lists', function () {
            $this->actingAs($this->owner)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all");

            expect($this->otherDone->fresh()->completed)->toBeTrue();
        });

        it('returns zero when nothing is completed', function () {
            $this->list->items()->update(['completed' => false]);

            $this->actingAs($this->owner)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all")
                ->assertStatus(200)
                ->assertJsonPath('unchecked', 0);
        });

        it('allows editors', function () {
            $editor = User::factory()->create();
            $this->list->sharedWith()->attach($editor->uuid, ['role' => 'editor']);

            $this->actingAs($editor)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all")
                ->assertStatus(200)
                ->assertJsonPath('unchecked', 2);
        });

        it('denies non-members', function () {
            $stranger = User::factory()->create();

            $this->actingAs($stranger)
                ->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all")
                ->assertStatus(403);

            expect($this->done1->fresh()->completed)->toBeTrue();
        });

        it('requires authentication', function () {
            $this->postJson("/api/v1/lists/{$this->list->uuid}/items/uncheck-all")
                ->assertStatus(401);
        });
    });

    describe('delete completed', function (): void {

        it('deletes only completed items and returns the remaining ones', function () {
            $response = $this->actingAs($this->owner)
                ->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed");

            $response->assertStatus(200)
                ->assertJsonPath('deleted', 2)
                ->assertJsonCount(1, 'items')
                ->assertJsonPath('items.0.uuid', $this->pending->uuid);

            $this->assertDatabaseMissing('list_items', ['uuid' => $this->done1->uuid]);
            $this->assertDatabaseMissing('list_items', ['uuid' => $this->done2->uuid]);
            $this->assertDatabaseHas('list_items', ['uuid' => $this->pending->uuid]);
        });

        it('does not touch items from other lists', function () {
            $this->actingAs($this->owner)
                ->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed");

            $this->assertDatabaseHas('list_items', ['uuid' => $this->otherDone->uuid]);
        });

        it('allows editors', function () {
            $editor = User::factory()->create();
            $this->list->sharedWith()->attach($editor->uuid, ['role' => 'editor']);

            $this->actingAs($editor)
                ->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed")
                ->assertStatus(200)
                ->assertJsonPath('deleted', 2);
        });

        it('denies non-members', function () {
            $stranger = User::factory()->create();

            $this->actingAs($stranger)
                ->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed")
                ->assertStatus(403);

            $this->assertDatabaseCount('list_items', 4);
        });

        it('requires authentication', function () {
            $this->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed")
                ->assertStatus(401);
        });

        it('is not mistaken for deleting a single item', function () {
            $this->actingAs($this->owner)
                ->deleteJson("/api/v1/lists/{$this->list->uuid}/items/completed")
                ->assertStatus(200)
                ->assertJsonStructure(['deleted', 'items']);
        });
    });
});

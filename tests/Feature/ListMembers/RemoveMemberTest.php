<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Member Remove', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->editor = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);
        $this->list->sharedWith()->attach($this->editor->uuid, ['role' => 'editor']);
    });

    it('allows the owner to remove an editor', function () {
        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$this->editor->uuid}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('custom_list_user', [
            'custom_list_uuid' => $this->list->uuid,
            'user_uuid' => $this->editor->uuid,
        ]);
    });

    it('revokes access of the removed editor', function () {
        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$this->editor->uuid}");

        $this->actingAs($this->editor)
            ->getJson("/api/v1/lists/{$this->list->uuid}")
            ->assertStatus(403);
    });

    it('denies editors from removing members', function () {
        $otherEditor = User::factory()->create();
        $this->list->sharedWith()->attach($otherEditor->uuid, ['role' => 'editor']);

        $this->actingAs($this->editor)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$otherEditor->uuid}")
            ->assertStatus(403);

        $this->assertDatabaseHas('custom_list_user', ['user_uuid' => $otherEditor->uuid]);
    });

    it('does not allow removing the owner', function () {
        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$this->owner->uuid}")
            ->assertStatus(409);

        $this->assertDatabaseHas('custom_list_user', [
            'custom_list_uuid' => $this->list->uuid,
            'user_uuid' => $this->owner->uuid,
        ]);
    });

    it('returns 404 when the user is not a member', function () {
        $stranger = User::factory()->create();

        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$stranger->uuid}")
            ->assertStatus(404);
    });

    it('requires authentication', function () {
        $this->deleteJson("/api/v1/lists/{$this->list->uuid}/members/{$this->editor->uuid}")
            ->assertStatus(401);
    });
});

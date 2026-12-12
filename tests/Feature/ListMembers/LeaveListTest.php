<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Leave', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->editor = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);
        $this->list->sharedWith()->attach($this->editor->uuid, ['role' => 'editor']);
    });

    it('allows an editor to leave the list', function () {
        $this->actingAs($this->editor)
            ->postJson("/api/v1/lists/{$this->list->uuid}/leave")
            ->assertStatus(204);

        $this->assertDatabaseMissing('custom_list_user', [
            'custom_list_uuid' => $this->list->uuid,
            'user_uuid' => $this->editor->uuid,
        ]);

        $this->actingAs($this->editor)
            ->getJson('/api/v1/lists')
            ->assertJsonCount(0, 'lists');
    });

    it('does not allow the owner to leave', function () {
        $this->actingAs($this->owner)
            ->postJson("/api/v1/lists/{$this->list->uuid}/leave")
            ->assertStatus(409);

        $this->assertDatabaseHas('custom_list_user', [
            'custom_list_uuid' => $this->list->uuid,
            'user_uuid' => $this->owner->uuid,
        ]);
    });

    it('denies non-members', function () {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->postJson("/api/v1/lists/{$this->list->uuid}/leave")
            ->assertStatus(403);
    });

    it('requires authentication', function () {
        $this->postJson("/api/v1/lists/{$this->list->uuid}/leave")
            ->assertStatus(401);
    });
});

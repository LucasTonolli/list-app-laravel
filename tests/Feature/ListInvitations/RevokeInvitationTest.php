<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Invitation Revoke', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);
        $this->invitation = $this->list->invitations()->create([
            'token' => 'revoke-token',
            'max_uses' => 5,
            'uses' => 0,
            'expires_at' => now()->addMinutes(5),
        ]);
    });

    it('allows the owner to revoke an invitation', function () {
        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/invitations/{$this->invitation->token}")
            ->assertStatus(204);

        $this->assertDatabaseMissing('list_invitations', ['uuid' => $this->invitation->uuid]);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->postJson("/api/v1/lists/{$this->list->uuid}/invitations/{$this->invitation->token}/accept")
            ->assertStatus(404);
    });

    it('denies editors', function () {
        $editor = User::factory()->create();
        $this->list->sharedWith()->attach($editor->uuid, ['role' => 'editor']);

        $this->actingAs($editor)
            ->deleteJson("/api/v1/lists/{$this->list->uuid}/invitations/{$this->invitation->token}")
            ->assertStatus(403);

        $this->assertDatabaseHas('list_invitations', ['uuid' => $this->invitation->uuid]);
    });

    it('returns 404 for a token of another list', function () {
        $otherList = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);

        $this->actingAs($this->owner)
            ->deleteJson("/api/v1/lists/{$otherList->uuid}/invitations/{$this->invitation->token}")
            ->assertStatus(404);

        $this->assertDatabaseHas('list_invitations', ['uuid' => $this->invitation->uuid]);
    });

    it('requires authentication', function () {
        $this->deleteJson("/api/v1/lists/{$this->list->uuid}/invitations/{$this->invitation->token}")
            ->assertStatus(401);
    });
});

<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Invitation Index', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);

        $this->active = $this->list->invitations()->create([
            'token' => 'active-token',
            'max_uses' => 5,
            'uses' => 1,
            'expires_at' => now()->addMinutes(5),
        ]);
        $this->list->invitations()->create([
            'token' => 'expired-token',
            'max_uses' => 5,
            'uses' => 0,
            'expires_at' => now()->subMinute(),
        ]);
        $this->list->invitations()->create([
            'token' => 'used-up-token',
            'max_uses' => 1,
            'uses' => 1,
            'expires_at' => now()->addMinutes(5),
        ]);
    });

    it('lists only active invitations to the owner', function () {
        $response = $this->actingAs($this->owner)
            ->getJson("/api/v1/lists/{$this->list->uuid}/invitations");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'invitations')
            ->assertJsonPath('invitations.0.token', 'active-token')
            ->assertJsonPath('invitations.0.uses', 1);
    });

    it('denies editors', function () {
        $editor = User::factory()->create();
        $this->list->sharedWith()->attach($editor->uuid, ['role' => 'editor']);

        $this->actingAs($editor)
            ->getJson("/api/v1/lists/{$this->list->uuid}/invitations")
            ->assertStatus(403);
    });

    it('requires authentication', function () {
        $this->getJson("/api/v1/lists/{$this->list->uuid}/invitations")
            ->assertStatus(401);
    });
});

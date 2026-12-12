<?php

use App\Models\CustomList;
use App\Models\User;

describe('List Members Index', function (): void {

    beforeEach(function () {
        $this->owner = User::factory()->create(['display_name' => 'Mãe']);
        $this->editor = User::factory()->create();
        $this->list = CustomList::factory()->create(['owner_uuid' => $this->owner->uuid]);
        $this->list->sharedWith()->attach($this->editor->uuid, ['role' => 'editor']);
    });

    it('allows the owner to list members', function () {
        $response = $this->actingAs($this->owner)
            ->getJson("/api/v1/lists/{$this->list->uuid}/members");

        $response->assertStatus(200)
            ->assertJsonCount(2, 'members')
            ->assertJsonStructure(['members' => ['*' => ['uuid', 'display_name', 'role', 'is_owner', 'joined_at']]]);

        $members = collect($response->json('members'))->keyBy('uuid');
        expect($members[$this->owner->uuid]['role'])->toBe('owner')
            ->and($members[$this->owner->uuid]['display_name'])->toBe('Mãe')
            ->and($members[$this->editor->uuid]['display_name'])->toBeNull()
            ->and($members[$this->owner->uuid]['is_owner'])->toBeTrue()
            ->and($members[$this->editor->uuid]['role'])->toBe('editor')
            ->and($members[$this->editor->uuid]['is_owner'])->toBeFalse()
            ->and($members[$this->editor->uuid]['joined_at'])->not->toBeNull();
    });

    it('allows an editor to list members', function () {
        $this->actingAs($this->editor)
            ->getJson("/api/v1/lists/{$this->list->uuid}/members")
            ->assertStatus(200)
            ->assertJsonCount(2, 'members');
    });

    it('denies non-members', function () {
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->getJson("/api/v1/lists/{$this->list->uuid}/members")
            ->assertStatus(403);
    });

    it('requires authentication', function () {
        $this->getJson("/api/v1/lists/{$this->list->uuid}/members")
            ->assertStatus(401);
    });
});

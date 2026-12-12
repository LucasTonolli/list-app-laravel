<?php

use App\Models\CustomList;
use App\Models\User;
use Illuminate\Support\Facades\Log;

describe('List Index', function (): void {

    beforeEach(function () {
        $this->user = User::factory()->create();
    });

    it('returns all lists owned by the user', function () {
        CustomList::factory()->count(3)->create(['owner_uuid' => $this->user->uuid]);

        $response = $this->actingAs($this->user)->getJson('/api/v1/lists');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'lists')
            ->assertJsonStructure([
                'lists' => [
                    '*' => ['uuid', 'title']
                ]
            ]);
    });

    it('returns lists shared with the user', function () {
        $owner = User::factory()->create();
        $sharedList = CustomList::factory()->create(['owner_uuid' => $owner->uuid]);
        $sharedList->sharedWith()->attach($this->user->uuid, ['role' => 'editor']);

        $response = $this->actingAs($this->user)->getJson('/api/v1/lists');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'lists');
    });

    it('returns both owned and shared lists', function () {
        CustomList::factory()->count(2)->create(['owner_uuid' => $this->user->uuid]);

        $owner = User::factory()->create();
        $sharedList = CustomList::factory()->create(['owner_uuid' => $owner->uuid]);
        $sharedList->sharedWith()->attach($this->user->uuid, ['role' => 'editor']);

        $response = $this->actingAs($this->user)->getJson('/api/v1/lists');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'lists');
    });

    it('does not return lists from other users', function () {
        $otherUser = User::factory()->create();
        CustomList::factory()->count(2)->create(['owner_uuid' => $otherUser->uuid]);
        CustomList::factory()->create(['owner_uuid' => $this->user->uuid]);

        $response = $this->actingAs($this->user)->getJson('/api/v1/lists');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'lists');
    });

    it('includes the user role in each list', function () {
        $owned = CustomList::factory()->create(['owner_uuid' => $this->user->uuid]);

        $owner = User::factory()->create();
        $shared = CustomList::factory()->create(['owner_uuid' => $owner->uuid]);
        $shared->sharedWith()->attach($this->user->uuid, ['role' => 'editor']);

        $response = $this->actingAs($this->user)->getJson('/api/v1/lists');

        $lists = collect($response->json('lists'))->keyBy('uuid');
        expect($lists[$owned->uuid]['role'])->toBe('owner')
            ->and($lists[$shared->uuid]['role'])->toBe('editor');
    });

    it('filters owned lists', function () {
        $owned = CustomList::factory()->create(['owner_uuid' => $this->user->uuid]);

        $owner = User::factory()->create();
        $shared = CustomList::factory()->create(['owner_uuid' => $owner->uuid]);
        $shared->sharedWith()->attach($this->user->uuid, ['role' => 'editor']);

        $this->actingAs($this->user)->getJson('/api/v1/lists?filter=owned')
            ->assertStatus(200)
            ->assertJsonCount(1, 'lists')
            ->assertJsonPath('lists.0.uuid', $owned->uuid);
    });

    it('filters shared lists', function () {
        CustomList::factory()->create(['owner_uuid' => $this->user->uuid]);

        $owner = User::factory()->create();
        $shared = CustomList::factory()->create(['owner_uuid' => $owner->uuid]);
        $shared->sharedWith()->attach($this->user->uuid, ['role' => 'editor']);

        $this->actingAs($this->user)->getJson('/api/v1/lists?filter=shared')
            ->assertStatus(200)
            ->assertJsonCount(1, 'lists')
            ->assertJsonPath('lists.0.uuid', $shared->uuid);
    });

    it('rejects an invalid filter', function () {
        $this->actingAs($this->user)->getJson('/api/v1/lists?filter=foo')
            ->assertStatus(422);
    });

    it('requires authentication', function () {
        $response = $this->getJson('/api/v1/lists');

        $response->assertStatus(401);
    });
});

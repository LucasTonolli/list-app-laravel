<?php

use App\Models\User;

describe('Profile Update', function (): void {

    beforeEach(function () {
        $this->user = User::factory()->create();
    });

    it('sets the display name', function () {
        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', ['display_name' => 'Pai'])
            ->assertStatus(200)
            ->assertJsonPath('user.uuid', $this->user->uuid)
            ->assertJsonPath('user.display_name', 'Pai');

        expect($this->user->fresh()->display_name)->toBe('Pai');
    });

    it('changes an existing display name', function () {
        $this->user->update(['display_name' => 'Pai']);

        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', ['display_name' => 'Papai'])
            ->assertStatus(200)
            ->assertJsonPath('user.display_name', 'Papai');
    });

    it('clears the display name with null', function () {
        $this->user->update(['display_name' => 'Pai']);

        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', ['display_name' => null])
            ->assertStatus(200)
            ->assertJsonPath('user.display_name', null);

        expect($this->user->fresh()->display_name)->toBeNull();
    });

    it('rejects a display name longer than 40 characters', function () {
        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', ['display_name' => str_repeat('a', 41)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['display_name']);
    });

    it('requires the display_name field', function () {
        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['display_name']);
    });

    it('only changes the authenticated user', function () {
        $other = User::factory()->create(['display_name' => 'Outro']);

        $this->actingAs($this->user)
            ->patchJson('/api/v1/me', ['display_name' => 'Eu']);

        expect($other->fresh()->display_name)->toBe('Outro');
    });

    it('exposes the display name on /api/user', function () {
        $this->user->update(['display_name' => 'Pai']);

        $this->actingAs($this->user)
            ->getJson('/api/user')
            ->assertJsonPath('display_name', 'Pai');
    });

    it('requires authentication', function () {
        $this->patchJson('/api/v1/me', ['display_name' => 'Pai'])
            ->assertStatus(401);
    });
});

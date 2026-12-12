<?php

use App\Models\User;

describe('Identity Registration', function (): void {

    it('creates an anonymous user and returns a token', function () {
        $response = $this->postJson('/api/v1/identities');

        $response->assertStatus(200)
            ->assertJsonStructure(['token']);

        expect($response->json('token'))->toBeString()->not->toBeEmpty();

        $this->assertDatabaseCount('users', 1);
    });

    it('creates unique users for each registration', function () {
        $response1 = $this->postJson('/api/v1/identities');
        $response2 = $this->postJson('/api/v1/identities');

        $response1->assertStatus(200);
        $response2->assertStatus(200);

        expect($response1->json('token'))->not->toBe($response2->json('token'));

        $this->assertDatabaseCount('users', 2);
    });
    it('stores the optional display name', function () {
        $this->postJson('/api/v1/identities', ['display_name' => 'Mãe'])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['display_name' => 'Mãe']);
    });

    it('leaves the display name null when not informed', function () {
        $this->postJson('/api/v1/identities')->assertStatus(200);

        expect(User::first()->display_name)->toBeNull();
    });

    it('treats a blank display name as no display name', function () {
        $this->postJson('/api/v1/identities', ['display_name' => '   '])
            ->assertStatus(200);

        expect(User::first()->display_name)->toBeNull();
    });

    it('trims the display name', function () {
        $this->postJson('/api/v1/identities', ['display_name' => '  Lucas  '])
            ->assertStatus(200);

        expect(User::first()->display_name)->toBe('Lucas');
    });

    it('rejects a display name longer than 40 characters', function () {
        $this->postJson('/api/v1/identities', ['display_name' => str_repeat('a', 41)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['display_name']);

        $this->assertDatabaseCount('users', 0);
    });
});

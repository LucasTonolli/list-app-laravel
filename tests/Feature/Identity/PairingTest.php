<?php

use App\Models\CustomList;
use App\Models\PairingCode;
use App\Models\User;
use App\Services\PairingService;
use Laravel\Sanctum\PersonalAccessToken;

describe('Device Pairing', function (): void {

    beforeEach(function () {
        $this->user = User::factory()->create();
    });

    function createPairingCode(User $user): string
    {
        return test()->actingAs($user)
            ->postJson('/api/v1/identities/pairing-codes')
            ->assertStatus(201)
            ->json('pairing_code.code');
    }

    describe('generating a code', function (): void {

        it('returns an 8-character code that expires in 5 minutes', function () {
            $this->freezeSecond();

            $response = $this->actingAs($this->user)->postJson('/api/v1/identities/pairing-codes');

            $response->assertStatus(201)
                ->assertJsonStructure(['pairing_code' => ['code', 'expires_at']]);

            $code = $response->json('pairing_code.code');
            expect($code)->toMatch('/^['.PairingService::ALPHABET.']{8}$/');
            expect(PairingCode::first()->expires_at->equalTo(now()->addMinutes(5)))->toBeTrue();
        });

        it('stores only a hash of the code', function () {
            $code = createPairingCode($this->user);

            $this->assertDatabaseMissing('pairing_codes', ['code_hash' => $code]);
            $this->assertDatabaseHas('pairing_codes', [
                'user_uuid' => $this->user->uuid,
                'code_hash' => hash('sha256', $code),
            ]);
        });

        it('invalidates the previous unused code', function () {
            $first = createPairingCode($this->user);
            createPairingCode($this->user);

            $this->assertDatabaseCount('pairing_codes', 1);

            $this->postJson('/api/v1/identities/pair', ['code' => $first])
                ->assertStatus(422);
        });

        it('requires authentication', function () {
            $this->postJson('/api/v1/identities/pairing-codes')
                ->assertStatus(401);
        });
    });

    describe('redeeming a code', function (): void {

        it('returns a new token for the same identity', function () {
            $code = createPairingCode($this->user);

            $response = $this->postJson('/api/v1/identities/pair', ['code' => $code]);

            $response->assertStatus(200)->assertJsonStructure(['token']);

            $token = PersonalAccessToken::findToken($response->json('token'));
            expect($token->tokenable_id)->toBe($this->user->uuid);
            $this->assertDatabaseCount('users', 1);
        });

        it('gives the new device access to the same lists', function () {
            $list = CustomList::factory()->create(['owner_uuid' => $this->user->uuid]);
            $code = createPairingCode($this->user);

            $token = $this->postJson('/api/v1/identities/pair', ['code' => $code])->json('token');

            $this->app['auth']->forgetGuards();

            $this->withToken($token)
                ->getJson("/api/v1/lists/{$list->uuid}")
                ->assertStatus(200);
        });

        it('accepts lowercase and separators', function () {
            $code = createPairingCode($this->user);
            $typed = strtolower(substr($code, 0, 4).'-'.substr($code, 4));

            $this->postJson('/api/v1/identities/pair', ['code' => $typed])
                ->assertStatus(200);
        });

        it('can be used only once', function () {
            $code = createPairingCode($this->user);

            $this->postJson('/api/v1/identities/pair', ['code' => $code])->assertStatus(200);
            $this->postJson('/api/v1/identities/pair', ['code' => $code])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['code']);
        });

        it('rejects an expired code', function () {
            $code = createPairingCode($this->user);

            $this->travel(6)->minutes();

            $this->postJson('/api/v1/identities/pair', ['code' => $code])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['code']);
        });

        it('rejects a wrong code', function () {
            createPairingCode($this->user);

            $this->postJson('/api/v1/identities/pair', ['code' => 'ZZZZZZZZ'])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['code']);
        });

        it('validates the code format', function () {
            $this->postJson('/api/v1/identities/pair', [])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['code']);

            $this->postJson('/api/v1/identities/pair', ['code' => 'ABC'])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['code']);
        });

        it('limits attempts per IP', function () {
            foreach (range(1, 5) as $attempt) {
                $this->postJson('/api/v1/identities/pair', ['code' => 'ZZZZZZZZ'])->assertStatus(422);
            }

            $this->postJson('/api/v1/identities/pair', ['code' => 'ZZZZZZZZ'])
                ->assertStatus(429);
        });
    });
});

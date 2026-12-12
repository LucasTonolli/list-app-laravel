<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;

final class IdentityService
{
    public function register(?string $displayName = null): string
    {
        $user = User::create([
            'display_name' => $displayName,
        ]);

        return $user->createToken('token')->plainTextToken;
    }

    public function updateDisplayName(User $user, ?string $displayName): User
    {
        $user->update([
            'display_name' => $displayName,
        ]);

        return $user;
    }
}

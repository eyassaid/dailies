<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Passport;

abstract class TestCase extends BaseTestCase
{
    /**
     * Passport::actingAs() with a token that has an id, which the admin Users page check needs
     * (codes and unlocks belong to a token).
     */
    protected function actingAsWithToken(User $user, string $tokenId = 'test-token'): User
    {
        Passport::actingAs($user);

        $user->withAccessToken(new AccessToken([
            'oauth_access_token_id' => $tokenId,
            'oauth_user_id' => $user->getAuthIdentifier(),
            'oauth_scopes' => [],
        ]));

        return $user;
    }

    /** Act as an admin who has already confirmed an emailed code for the Users page. */
    protected function actingAsVerifiedAdmin(User $admin, string $tokenId = 'test-token'): User
    {
        $this->actingAsWithToken($admin, $tokenId);

        $until = now()->addMinutes(15);
        Cache::put('admin-unlocked:'.$tokenId, ['until' => $until->getTimestamp()], $until);

        return $admin;
    }
}

<?php

namespace Tests\Feature\Notification;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class PushSubscriptionControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/device-1';

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'endpoint' => self::ENDPOINT,
            'keys' => ['p256dh' => 'public-key', 'auth' => 'auth-secret'],
        ], $overrides);
    }

    public function test_guest_cannot_manage_subscriptions(): void
    {
        $this->postJson('/api/push-subscriptions', $this->payload())->assertUnauthorized();
        $this->deleteJson('/api/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertUnauthorized();
    }

    public function test_user_can_register_this_browser(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->postJson('/api/push-subscriptions', $this->payload())
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'created_at']])
            ->assertJsonMissingPath('data.auth_token');

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $user->id,
            'endpoint' => self::ENDPOINT,
            'endpoint_hash' => hash('sha256', self::ENDPOINT),
            'public_key' => 'public-key',
            'auth_token' => 'auth-secret',
            'content_encoding' => 'aes128gcm',
        ]);
    }

    public function test_subscribing_again_updates_the_same_device(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->postJson('/api/push-subscriptions', $this->payload())->assertCreated();
        $this->postJson('/api/push-subscriptions', $this->payload(['keys' => ['auth' => 'new-secret']]))->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', ['auth_token' => 'new-secret']);
    }

    public function test_a_browser_moves_to_the_account_that_signed_in_last(): void
    {
        $previous = User::factory()->create();
        PushSubscription::factory()->for($previous)->create(['endpoint' => self::ENDPOINT]);
        $current = User::factory()->create();
        Passport::actingAs($current);

        $this->postJson('/api/push-subscriptions', $this->payload())->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $current->id]);
    }

    public function test_invalid_subscription_is_rejected(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->postJson('/api/push-subscriptions', ['endpoint' => 'http://insecure.example/push', 'content_encoding' => 'gzip'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['endpoint', 'keys', 'keys.p256dh', 'keys.auth', 'content_encoding']);
    }

    public function test_user_can_forget_this_browser(): void
    {
        $user = User::factory()->create();
        PushSubscription::factory()->for($user)->create(['endpoint' => self::ENDPOINT]);
        Passport::actingAs($user);

        $this->deleteJson('/api/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertNoContent();

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_user_cannot_remove_someone_elses_device(): void
    {
        PushSubscription::factory()->create(['endpoint' => self::ENDPOINT]);
        Passport::actingAs(User::factory()->create());

        $this->deleteJson('/api/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertNoContent();

        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_forgetting_requires_an_endpoint(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->deleteJson('/api/push-subscriptions', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['endpoint']);
    }
}

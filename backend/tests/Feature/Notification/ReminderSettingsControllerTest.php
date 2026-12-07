<?php

namespace Tests\Feature\Notification;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ReminderSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_reminder_settings(): void
    {
        $this->getJson('/api/reminder-settings')->assertUnauthorized();
        $this->putJson('/api/reminder-settings', [])->assertUnauthorized();
    }

    public function test_new_accounts_have_reminders_off(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/reminder-settings')
            ->assertOk()
            ->assertExactJson(['data' => [
                'enabled' => false,
                'time' => '20:00',
                'timezone' => 'UTC',
                'locale' => 'en',
                'push' => ['available' => false, 'public_key' => null],
            ]]);
    }

    public function test_push_key_is_shared_once_the_server_has_vapid_keys(): void
    {
        config(['webpush.vapid.public_key' => 'public-key', 'webpush.vapid.private_key' => 'private-key']);
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/reminder-settings')
            ->assertOk()
            ->assertJsonPath('data.push', ['available' => true, 'public_key' => 'public-key']);
    }

    public function test_user_can_turn_reminders_on_at_a_local_time(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->putJson('/api/reminder-settings', [
            'enabled' => true,
            'time' => '07:30',
            'timezone' => 'Asia/Riyadh',
            'locale' => 'ar',
        ])
            ->assertOk()
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.time', '07:30')
            ->assertJsonPath('data.timezone', 'Asia/Riyadh')
            ->assertJsonPath('data.locale', 'ar');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'goal_reminders_enabled' => true,
            'goal_reminder_time' => '07:30',
            'timezone' => 'Asia/Riyadh',
            'locale' => 'ar',
        ]);
    }

    public function test_partial_update_keeps_other_settings(): void
    {
        $user = User::factory()->create(['goal_reminders_enabled' => true, 'goal_reminder_time' => '06:00']);
        Passport::actingAs($user);

        $this->putJson('/api/reminder-settings', ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('data.enabled', false)
            ->assertJsonPath('data.time', '06:00');
    }

    public function test_invalid_settings_are_rejected(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/reminder-settings', [
            'enabled' => 'sometimes',
            'time' => '25:00',
            'timezone' => 'Mars/Olympus_Mons',
            'locale' => 'fr',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['enabled', 'time', 'timezone', 'locale']);
    }
}

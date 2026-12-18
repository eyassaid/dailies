<?php

namespace Tests\Feature\Admin;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin']);
    }

    public function test_guest_cannot_access_admin_users(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_regular_user_cannot_manage_users(): void
    {
        $other = User::factory()->pending()->create();
        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/admin/users')->assertForbidden();
        $this->patchJson("/api/admin/users/{$other->id}", ['bills_approved' => true])->assertForbidden();

        $this->assertNull($other->fresh()->bills_approved_at);
    }

    public function test_admin_lists_users_with_storage_usage_pending_first(): void
    {
        $approved = User::factory()->create(['name' => 'Approved']);
        Bill::factory()->for($approved)->create(['image_size' => 1000]);
        Bill::factory()->for($approved)->create(['image_size' => 2500]);
        User::factory()->pending()->create(['name' => 'Pending']);
        $this->actingAsVerifiedAdmin($this->admin);

        $this->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Pending')
            ->assertJsonPath('data.0.bills_approved', false)
            ->assertJsonPath('data.1.name', 'Approved')
            ->assertJsonPath('data.1.storage_used', 3500)
            ->assertJsonPath('data.1.storage_quota', 50 * 1024 * 1024)
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'is_admin', 'bills_approved', 'bills_approved_at', 'storage_quota', 'storage_used', 'created_at']], 'meta']);
    }

    public function test_admin_can_filter_and_search_users(): void
    {
        User::factory()->pending()->create(['name' => 'Waiting Wendy']);
        User::factory()->create(['name' => 'Approved Amy', 'email' => 'amy@example.com']);
        $this->actingAsVerifiedAdmin($this->admin);

        $this->getJson('/api/admin/users?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Waiting Wendy');

        $this->getJson('/api/admin/users?status=approved')
            ->assertOk()
            ->assertJsonCount(2, 'data'); // Amy and the admin

        $this->getJson('/api/admin/users?search=amy@')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Approved Amy');

        $this->getJson('/api/admin/users?status=blocked')->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_admin_can_approve_and_revoke_access_to_bills(): void
    {
        $user = User::factory()->pending()->create();
        $this->actingAsVerifiedAdmin($this->admin);

        $this->patchJson("/api/admin/users/{$user->id}", ['bills_approved' => true])
            ->assertOk()
            ->assertJsonPath('data.bills_approved', true);
        $this->assertNotNull($user->fresh()->bills_approved_at);

        $this->patchJson("/api/admin/users/{$user->id}", ['bills_approved' => false])
            ->assertOk()
            ->assertJsonPath('data.bills_approved', false);
        $this->assertNull($user->fresh()->bills_approved_at);
    }

    public function test_approved_user_can_then_open_bills(): void
    {
        $user = User::factory()->pending()->create();

        Passport::actingAs($user);
        $this->getJson('/api/bills')->assertForbidden();

        $this->actingAsVerifiedAdmin($this->admin);
        $this->patchJson("/api/admin/users/{$user->id}", ['bills_approved' => true])->assertOk();

        Passport::actingAs($user->fresh());
        $this->getJson('/api/bills')->assertOk();
    }

    public function test_admin_can_change_storage_limit(): void
    {
        $user = User::factory()->create();
        Bill::factory()->for($user)->create(['image_size' => 4096]);
        $this->actingAsVerifiedAdmin($this->admin);

        $this->patchJson("/api/admin/users/{$user->id}", ['storage_quota_mb' => 200])
            ->assertOk()
            ->assertJsonPath('data.storage_quota', 200 * 1024 * 1024)
            ->assertJsonPath('data.storage_used', 4096);

        $this->assertSame(200 * 1024 * 1024, $user->fresh()->storage_quota);
    }

    public function test_update_validates_input(): void
    {
        $user = User::factory()->create();
        $this->actingAsVerifiedAdmin($this->admin);

        $this->patchJson("/api/admin/users/{$user->id}", ['storage_quota_mb' => 0, 'bills_approved' => 'maybe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['storage_quota_mb', 'bills_approved']);
    }

    public function test_admin_rights_cannot_be_granted_through_the_api(): void
    {
        $user = User::factory()->create();
        $this->actingAsVerifiedAdmin($this->admin);

        $this->patchJson("/api/admin/users/{$user->id}", ['is_admin' => true])->assertOk();

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_updating_missing_user_returns_404(): void
    {
        $this->actingAsVerifiedAdmin($this->admin);

        $this->patchJson('/api/admin/users/999', ['bills_approved' => true])->assertNotFound();
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_promotes_an_existing_account(): void
    {
        $user = User::factory()->pending()->create(['email' => 'boss@example.com']);

        $this->artisan('users:make-admin', ['email' => 'boss@example.com'])
            ->expectsOutput('boss@example.com is now an admin.')
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->is_admin);
        $this->assertTrue($user->fresh()->hasBillAccess());
    }

    public function test_creates_a_new_admin_account(): void
    {
        $this->artisan('users:make-admin', ['email' => 'new@example.com'])
            ->expectsQuestion('Name', 'New Admin')
            ->expectsQuestion('Password (at least 8 characters)', 'secret-password')
            ->expectsOutput('Admin account created for new@example.com.')
            ->assertSuccessful();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($user->is_admin);
        $this->assertSame('New Admin', $user->name);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_rejects_a_short_password(): void
    {
        $this->artisan('users:make-admin', ['email' => 'new@example.com'])
            ->expectsQuestion('Name', 'New Admin')
            ->expectsQuestion('Password (at least 8 characters)', 'short')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_rejects_an_invalid_email(): void
    {
        $this->artisan('users:make-admin', ['email' => 'not-an-email'])->assertFailed();
    }
}

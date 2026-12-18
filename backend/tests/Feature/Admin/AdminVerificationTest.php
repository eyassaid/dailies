<?php

namespace Tests\Feature\Admin;

use App\Mail\Auth\VerificationCodeMail;
use App\Models\User;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Tests\TestCase;
use Throwable;

class AdminVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com']);
    }

    private function sendCode(): string
    {
        $this->postJson('/api/admin/verification/send')
            ->assertOk()
            ->assertJsonPath('data.expires_in', 300);

        return Mail::sent(VerificationCodeMail::class)->last()->code;
    }

    public function test_users_page_is_locked_until_a_code_is_confirmed(): void
    {
        $this->actingAsWithToken($this->admin);

        $this->getJson('/api/admin/users')
            ->assertForbidden()
            ->assertJsonPath('code', 'admin_verification_required');
        $this->patchJson("/api/admin/users/{$this->admin->id}", ['bills_approved' => true])
            ->assertForbidden()
            ->assertJsonPath('code', 'admin_verification_required');
    }

    public function test_opening_the_page_sends_nothing(): void
    {
        $this->actingAsWithToken($this->admin);

        $this->getJson('/api/admin/verification')
            ->assertOk()
            ->assertJsonPath('data.unlocked', false)
            ->assertJsonPath('data.unlocked_until', null);
        $this->getJson('/api/admin/users')->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_correct_code_unlocks_the_page_for_fifteen_minutes(): void
    {
        $this->actingAsWithToken($this->admin);
        $code = $this->sendCode();

        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail) => $mail->hasTo('admin@example.com')
            && $mail->purpose === VerificationCodeService::PURPOSE_ADMIN);

        $this->postJson('/api/admin/verification/verify', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.unlocked', true);

        $this->getJson('/api/admin/verification')->assertJsonPath('data.unlocked', true);
        $this->getJson('/api/admin/users')->assertOk();

        $this->travel(14)->minutes();
        $this->getJson('/api/admin/users')->assertOk();

        $this->travel(2)->minutes();
        $this->getJson('/api/admin/users')
            ->assertForbidden()
            ->assertJsonPath('code', 'admin_verification_required');
        $this->getJson('/api/admin/verification')->assertJsonPath('data.unlocked', false);
    }

    /** Regression: Redis returns stored numbers as strings, which once made a correct code unlock nothing. */
    public function test_correct_code_unlocks_the_page_on_redis(): void
    {
        config(['cache.default' => 'redis']);
        try {
            Cache::store('redis')->get('probe');
        } catch (Throwable) {
            $this->markTestSkipped('Redis is not reachable.');
        }

        $tokenId = 'redis-test-'.Str::random(8);
        $this->actingAsWithToken($this->admin, $tokenId);

        try {
            $this->postJson('/api/admin/verification/verify', ['code' => $this->sendCode()])
                ->assertOk()
                ->assertJsonPath('data.unlocked', true);
            $this->getJson('/api/admin/users')->assertOk();
        } finally {
            Cache::forget('admin-unlocked:'.$tokenId);
        }
    }

    public function test_wrong_code_does_not_unlock(): void
    {
        $this->actingAsWithToken($this->admin);
        $code = $this->sendCode();

        $this->postJson('/api/admin/verification/verify', ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_code_expires_after_five_minutes(): void
    {
        $this->actingAsWithToken($this->admin);
        $code = $this->sendCode();

        $this->travel(6)->minutes();

        $this->postJson('/api/admin/verification/verify', ['code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_resend_is_refused_within_a_minute(): void
    {
        $this->actingAsWithToken($this->admin);
        $this->sendCode();

        $this->postJson('/api/admin/verification/send')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
        Mail::assertSentCount(1);
    }

    public function test_unlock_belongs_to_the_session_that_confirmed_it(): void
    {
        $this->actingAsWithToken($this->admin, 'laptop');
        $this->postJson('/api/admin/verification/verify', ['code' => $this->sendCode()])->assertOk();
        $this->getJson('/api/admin/users')->assertOk();

        // Same admin, another token (another browser, or a stolen token)
        $this->actingAsWithToken($this->admin, 'phone');
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_a_code_sent_to_one_session_cannot_unlock_another(): void
    {
        $this->actingAsWithToken($this->admin, 'laptop');
        $code = $this->sendCode();

        $this->actingAsWithToken($this->admin, 'phone');
        $this->postJson('/api/admin/verification/verify', ['code' => $code])->assertUnprocessable();
    }

    public function test_logout_locks_the_page_again(): void
    {
        $this->actingAsVerifiedAdmin($this->admin, 'laptop');
        $this->getJson('/api/admin/users')->assertOk();

        $this->postJson('/api/auth/logout')->assertNoContent();

        $this->actingAsWithToken($this->admin, 'laptop');
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_regular_users_cannot_use_verification(): void
    {
        $this->actingAsWithToken(User::factory()->create());

        $this->getJson('/api/admin/verification')->assertForbidden();
        $this->postJson('/api/admin/verification/send')->assertForbidden();
        $this->postJson('/api/admin/verification/verify', ['code' => '123456'])->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();

        Mail::assertNothingSent();
    }

    public function test_guests_cannot_use_verification(): void
    {
        $this->getJson('/api/admin/verification')->assertUnauthorized();
        $this->postJson('/api/admin/verification/send')->assertUnauthorized();
    }

    public function test_a_session_without_a_token_id_cannot_request_a_code(): void
    {
        Passport::actingAs($this->admin);

        $this->postJson('/api/admin/verification/send')->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_verify_validates_the_code(): void
    {
        $this->actingAsWithToken($this->admin);

        $this->postJson('/api/admin/verification/verify', ['code' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Mail\Auth\VerificationCodeMail;
use App\Models\User;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client', 'users');
        Mail::fake();
        $this->admin = User::factory()->admin()->create(['email' => 'admin@example.com', 'password' => 'secret-pass']);
    }

    /** Log in with the password and return [challenge, emailed code]. */
    private function startAdminLogin(): array
    {
        $challenge = $this->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'secret-pass'])
            ->assertOk()
            ->json('data.challenge');

        return [$challenge, $this->lastCode()];
    }

    private function lastCode(): string
    {
        $mails = Mail::sent(VerificationCodeMail::class);
        $this->assertNotEmpty($mails, 'No code was emailed.');

        return $mails->last()->code;
    }

    private function wrongCode(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_admin_login_returns_a_challenge_and_emails_a_code_instead_of_a_token(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('data.two_factor_required', true)
            ->assertJsonPath('data.expires_in', 300)
            ->assertJsonMissingPath('token')
            ->assertJsonMissingPath('data.email')
            ->assertJsonStructure(['data' => ['challenge', 'expires_in', 'resend_in']]);

        Mail::assertSent(VerificationCodeMail::class, fn (VerificationCodeMail $mail) => $mail->hasTo('admin@example.com')
            && $mail->purpose === VerificationCodeService::PURPOSE_LOGIN);
    }

    public function test_wrong_password_sends_no_code(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'admin@example.com', 'password' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        Mail::assertNothingSent();
    }

    public function test_regular_user_login_is_unchanged(): void
    {
        User::factory()->create(['email' => 'sara@example.com', 'password' => 'secret-pass']);

        $this->postJson('/api/auth/login', ['email' => 'sara@example.com', 'password' => 'secret-pass'])
            ->assertOk()
            ->assertJsonPath('data.email', 'sara@example.com')
            ->assertJsonStructure(['token']);

        Mail::assertNothingSent();
    }

    public function test_correct_code_signs_the_admin_in(): void
    {
        [$challenge, $code] = $this->startAdminLogin();

        $token = $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@example.com')
            ->assertJsonPath('data.is_admin', true)
            ->json('token');

        $this->assertNotEmpty($token);
        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.id', $this->admin->id);
    }

    public function test_wrong_code_is_rejected(): void
    {
        [$challenge, $code] = $this->startAdminLogin();

        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $this->wrongCode($code)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code'])
            ->assertJsonMissingPath('token');
    }

    public function test_five_wrong_codes_end_the_challenge(): void
    {
        [$challenge, $code] = $this->startAdminLogin();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $this->wrongCode($code)])
                ->assertUnprocessable();
        }

        $this->travel(2)->minutes(); // past the verify rate limit, still inside the code's lifetime
        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_code_expires_after_five_minutes(): void
    {
        [$challenge, $code] = $this->startAdminLogin();

        $this->travel(6)->minutes();

        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_code_works_only_once(): void
    {
        [$challenge, $code] = $this->startAdminLogin();

        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $code])->assertOk();
        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $code])->assertUnprocessable();
    }

    public function test_resend_waits_a_minute_then_replaces_the_code(): void
    {
        [$challenge, $first] = $this->startAdminLogin();

        $this->postJson('/api/auth/login/resend', ['challenge' => $challenge])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $this->travel(61)->seconds();

        $this->postJson('/api/auth/login/resend', ['challenge' => $challenge])
            ->assertOk()
            ->assertJsonPath('data.challenge', $challenge);
        Mail::assertSentCount(2);
        $second = $this->lastCode();

        if ($first !== $second) {
            $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $first])->assertUnprocessable();
        }
        $this->postJson('/api/auth/login/verify', ['challenge' => $challenge, 'code' => $second])->assertOk();
    }

    public function test_resend_for_an_unknown_challenge_fails(): void
    {
        $this->postJson('/api/auth/login/resend', ['challenge' => str_repeat('x', 64)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        Mail::assertNothingSent();
    }

    public function test_verify_validates_input(): void
    {
        $this->postJson('/api/auth/login/verify', ['challenge' => 'short', 'code' => '12ab'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['challenge', 'code']);
    }
}

<?php

namespace Tests\Unit\Auth;

use App\Mail\Auth\VerificationCodeMail;
use App\Models\User;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class VerificationCodeServiceTest extends TestCase
{
    private VerificationCodeService $codes;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->codes = new VerificationCodeService;
        $this->user = new User(['email' => 'admin@example.com', 'name' => 'Admin']);
        $this->user->id = 3;
    }

    private function sendAndCatchCode(string $key = 'k'): string
    {
        $this->codes->send($key, $this->user, VerificationCodeService::PURPOSE_ADMIN);

        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function assertRejected(string $key, string $code): void
    {
        try {
            $this->codes->verify($key, $code);
            $this->fail('The code should have been rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }
    }

    public function test_sends_a_six_digit_code_and_stores_only_its_hash(): void
    {
        $code = $this->sendAndCatchCode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        Mail::assertSent(VerificationCodeMail::class, fn ($mail) => $mail->hasTo('admin@example.com'));

        $entry = $this->codes->pending('k');
        $this->assertNotSame($code, $entry['code_hash']);
        $this->assertStringNotContainsString($code, json_encode($entry));
    }

    public function test_correct_code_returns_the_user_id_and_works_once(): void
    {
        $code = $this->sendAndCatchCode();

        $this->assertSame(3, $this->codes->verify('k', $code));
        $this->assertRejected('k', $code);
    }

    public function test_code_expires_after_five_minutes(): void
    {
        $code = $this->sendAndCatchCode();

        $this->travel(VerificationCodeService::CODE_TTL + 1)->seconds();

        $this->assertRejected('k', $code);
    }

    public function test_code_is_dropped_after_five_wrong_attempts(): void
    {
        $code = $this->sendAndCatchCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < VerificationCodeService::MAX_ATTEMPTS; $i++) {
            $this->assertRejected('k', $wrong);
        }

        $this->assertNull($this->codes->pending('k'));
        $this->assertRejected('k', $code);
    }

    public function test_resending_within_the_cooldown_is_refused_and_after_it_replaces_the_old_code(): void
    {
        $first = $this->sendAndCatchCode();

        try {
            $this->codes->send('k', $this->user, VerificationCodeService::PURPOSE_ADMIN);
            $this->fail('A resend within the cooldown should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('code', $e->errors());
        }

        $this->travel(VerificationCodeService::RESEND_COOLDOWN + 1)->seconds();
        Mail::fake();
        $second = $this->sendAndCatchCode();

        if ($first !== $second) { // one in a million they match
            $this->assertRejected('k', $first);
        }
        $this->assertSame(3, $this->codes->verify('k', $second));
    }

    public function test_a_failed_send_does_not_leave_a_code_behind(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

        try {
            $this->codes->send('k', $this->user, VerificationCodeService::PURPOSE_LOGIN);
            $this->fail('The mail failure should be rethrown.');
        } catch (RuntimeException) {
            $this->assertNull(Cache::get('verification-code:k'));
        }
    }
}

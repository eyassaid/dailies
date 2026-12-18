<?php

namespace App\Mail\Auth;

use App\Services\Auth\VerificationCodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A one-time code for signing in as an admin or for opening the admin Users page. */
class VerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $purpose,
        public readonly int $minutes,
        public readonly ?string $ip = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->purpose === VerificationCodeService::PURPOSE_LOGIN
                ? __('Your admin sign-in code')
                : __('Your code to open the Users page'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.auth.verification-code',
            with: [
                'intro' => $this->purpose === VerificationCodeService::PURPOSE_LOGIN
                    ? __('Use this code to finish signing in to your admin account.')
                    : __('Use this code to open the Users page.'),
                'requestedAt' => now()->toDayDateTimeString().' UTC',
            ],
        );
    }
}

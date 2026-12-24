<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The 6-digit code for a password reset. HTML with a plain-text copy, and no
 * links in either on purpose: nothing to click, nothing to fake.
 */
class PasswordResetCode extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('account.mail_subject', ['site' => __('common.site_name')]));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset-code-html',
            text: 'emails.password-reset-code',
        );
    }
}

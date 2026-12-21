<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestMail extends Command
{
    protected $signature = 'safedeal:test-mail {email : Where to send the test message}';

    protected $description = 'Send one test email to check the MAIL_* settings (used by scripts/setup-mail.sh)';

    public function handle(): int
    {
        $to = (string) $this->argument('email');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $this->line('Mailer: '.config('mail.default').'  From: '.config('mail.from.address'));

        try {
            Mail::raw('Safe Deal test email. If you can read this, password reset codes can be sent.', function ($m) use ($to) {
                $m->to($to)->subject('Safe Deal test email');
            });
        } catch (Throwable $e) {
            $this->error('Sending failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER is "log": nothing was sent, the message was written to storage/logs. Run scripts/setup-mail.sh.');

            return self::SUCCESS;
        }

        $this->info("Sent to {$to}. Check the inbox (and the spam folder).");

        return self::SUCCESS;
    }
}

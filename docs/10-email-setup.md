# Outgoing email (password reset codes)

"Forgot password" sends a 6-digit code to the person's email. The site needs an SMTP account to send it.
Until it is set up, `MAIL_MAILER=log` is used: nothing is sent, the message is only written to `storage/logs/laravel.log`
(fine for testing on the server: `grep -A3 "password reset" storage/logs/laravel.log`, but real users get nothing).

## Set it up (one command)

```
cd ~/safe-deal && git pull && bash scripts/update.sh
bash scripts/setup-mail.sh
```

It asks for host, port, username, password (hidden), the sender address and name, writes them to `.env`
(never to git), refreshes the config and can send a test email (`php artisan safedeal:test-mail you@example.com`).

## Which mail service

Any SMTP service works. The code does not depend on one. Options that suit a small site:

- **Brevo** (free plan, about 300 emails a day). Host `smtp-relay.brevo.com`, port 587. Username and an SMTP key come from the Brevo account (SMTP & API page). The sender address must be confirmed in Brevo.
- **Gmail** with an app password (needs 2-step verification on the Google account). Host `smtp.gmail.com`, port 587, username is the Gmail address, the password is the 16-letter app password, sender address is the same Gmail address. Good for a test, not for a growing site (low daily limit, and mail may land in spam).
- **Your own domain mail** (any host's SMTP). Best sender reputation if SPF and DKIM are set up.

Port 587 uses STARTTLS (`MAIL_SCHEME=smtp`), port 465 uses `smtps`. The script picks it from the port.

## Notes

- Outgoing SMTP ports are sometimes blocked by a host or an ISP. On the Proxmox LXC they normally work. If sending fails, the log in `storage/logs/laravel.log` says why.
- Codes are 6 digits, work 15 minutes, one live code per person, 5 wrong tries kill the code, one code a minute and five an hour per email.
- Settings used: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` (placeholders are in `.env.example`).
- When the site moves to ordinary hosting: run `bash scripts/setup-mail.sh` again there (or copy these keys into its `.env`).

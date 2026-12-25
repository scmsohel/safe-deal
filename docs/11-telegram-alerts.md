# Telegram alerts for the admin

A Telegram bot tells the admin what happens on the site, so nobody has to sit on the website.
This is only for the ADMIN (phone verification through Telegram stays cancelled, see `decisions.md`).

## Set it up (about 3 minutes)
1. In Telegram open **@BotFather**, send `/newbot`, choose a name and a username. Copy the **token** (looks like `123456789:AbC...`). Do not paste it in chat or in the repo.
2. Open your new bot in Telegram, press **Start**, send `hi`.
3. On the server: `cd ~/safe-deal && bash scripts/setup-telegram.sh`. Paste the token (hidden). The script finds your chat id by itself, saves both values in `.env` and sends a test message.

Nothing is sent while `TELEGRAM_BOT_TOKEN` or `TELEGRAM_ADMIN_CHAT_ID` is empty, and a Telegram problem never breaks the site (see `App\Services\Telegram\TelegramNotifier`).

## What is sent now (step 1)
- New sign-up (Google or form).
- Every important deal event (`AdminAlerts::DEAL_EVENTS`): deal created, accepted, declined, payment sent (needs the admin), payment confirmed, payment not found (with the admin's note), seller cannot deliver, refund asked, buyer confirmed receipt (payout due), admin called (with the reason), released after the deadline, admin decisions, payout and refund recorded, cancelled, reported, payment time ran out, payment check late. Each message has the deal code, title, amount, buyer, seller, who did it, the note, and a link to the deal.
- No phone numbers, NID data or passwords are ever put in a message.

## Planned next steps (one at a time)
2. NID request submitted, approved or rejected (with the reason); profile and mobile number change requests (review).
3. Two-way: buttons under a message (Approve payment, Reject) and reply from Telegram to the deal chat, through a webhook (`TELEGRAM_WEBHOOK_SECRET`).
4. More alerts: error 500 on the site, disk almost full, a backup failed, big deals, daily summary, a rating of 1 or 2 stars.
5. An admin page to switch each kind of alert on or off.

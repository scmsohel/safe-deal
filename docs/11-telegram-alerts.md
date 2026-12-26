# Telegram alerts for the admin

The site tells the admin on Telegram about sign-ups, deals, payments, identity checks, number changes and safety changes. It is for alerts only, not for verifying phone numbers.

## Set it up

1. In Telegram, open **@BotFather**, send `/newbot`, and copy the token it gives.
2. Open your new bot, press **Start** and send `hi`.
3. Either use the Telegram page in the admin panel (paste the token, find the chat, save, send a test), or on the server:

```bash
bash scripts/setup-telegram.sh
```

Never put the token in git or in a chat with an assistant.

## Moving the site

A token saved from the admin panel is stored encrypted in the database. It moves with the database dump and only works with the same `APP_KEY`. A token in `.env` moves with `.env`. No webhook is used, so a new domain needs no change in Telegram.

## If nothing arrives

`php artisan safedeal:telegram-test`, then `bash scripts/last-error.sh`. A failed message is logged as "Telegram alert not sent" and never stops a deal.

## Step 3: buttons and replies (two-way)

- Under a "payment sent" alert: **Approve** (asks "are you sure?", second tap does it) and **Reject** (the bot asks for a reason; **reply to that question** and the text is used as the reject note). Same for NID requests and mobile-number change requests.
- When a deal needs the admin ("admin called" or "seller cannot deliver"), **reply** to the alert and your text goes into the deal chat as the admin. New chat messages from users while the deal is in dispute also arrive as alerts you can reply to.
- Setup: save token and chat ID, then press **Connect two-way** on `/admin/settings/telegram`. The site address (`APP_URL`) must be https. Telegram then calls `POST /telegram/webhook/{secret}`.
- Safety: the secret is in the address AND in the `X-Telegram-Bot-Api-Secret-Token` header (wrong one gives 404); only the admin chat is obeyed; actions run as the admin account that pressed "Connect"; all normal rules and history entries apply; the same update is never done twice.
- Cannot be run in the sandbox; tests are in `tests/Feature/TelegramStep3Test.php`.

## Step 4: system and safety alerts

- **Site error (500):** the same problem is reported once per 15 minutes; page path only (no query string), error type, short reason, file:line. Full detail: `bash scripts/last-error.sh`.
- **Disk almost full:** `safedeal:check-disk` runs hourly; alert at `SAFEDEAL_ALERT_DISK_PERCENT` (default 90), at most once a day. Note: this sees the container's disk, not the Proxmox host storage.
- **Big payment:** a payment alert gets a "big amount" line when the deal is at least `SAFEDEAL_ALERT_BIG_AMOUNT` taka (default 10000).
- **Low rating:** 1 or 2 stars (with the comment).
- **Suspicious:** a TrxID that was used before; a NID number already held by another account (the number itself is never sent).
- **Daily summary:** every day 21:00 (Dhaka): new members, new deals, finished deals, waiting payments, disputes, waiting NID requests.
- **From any script** (for example a future backup script): `php artisan safedeal:telegram-notify "Backup failed"`. No backup script exists yet; when it is written, call this on failure.
- Not built: a page to switch each alert on/off (step 5).

## Step 5: choose which alerts arrive

Admin panel, sidebar "Telegram alerts" (`/admin/settings/alerts`): one switch per kind (sign-ups, NID checks, mobile number requests, name/payout changes, normal deal news, news that needs the admin, low ratings, site errors, disk, suspicious actions, daily summary). All are on by default. Settings keys `tg_alert_*`; the check is `AdminAlerts::on()`. Messages from `safedeal:telegram-notify` and the test message are always sent. A switched-off alert changes nothing on the site; it is only not sent.

## Live chat (help bot -> Telegram -> back)

- When the help bot has no answer it offers **"Talk to a live agent"** (also a small link under the typing box). The visitor needs no account. The message is saved (`support_chats`, `support_messages`) and sent to the admin on Telegram. The admin **replies to that Telegram message**; the visitor's open chat box picks the answer up within about 2.5 seconds (it asks the server; Reverb is not used because guests have no login for a private channel).
- Needs two-way Telegram (see step 3): the reply arrives through the webhook (`tg:support:{messageId}` maps a Telegram message to the chat).
- Safety: each chat has a secret token kept only in the visitor's browser (localStorage); polling sends it in the header `X-Support-Token`, never in the address. Messages are at most 500 characters, at most 200 per chat, 5 new chats per hour per address, 20 sends per minute.
- Admin switch: "Telegram alerts" page -> "Live chat". Messages are still saved when it is off.
- Not built: an admin page that lists chats, closing a chat, deleting old chats. Chats stay in the database until someone adds a clean-up.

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

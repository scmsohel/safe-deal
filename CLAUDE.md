# Instructions for AI assistants working on Safe Deal

Read this file fully before touching code. It applies to Claude, ChatGPT, Gemini, Copilot or any other assistant.

## First steps in every session

1. Read `docs/00-START-HERE.md`.
2. Open `docs/08-roadmap-progress.md`. Work on the first unchecked item unless the owner says otherwise.
3. Before you finish, **update `docs/08-roadmap-progress.md`**: tick what is done and write under "Where I stopped" exactly what the next person must do. Then commit and push. The owner may switch assistants at any time, so unfinished work must be described, not left in your head.

## The owner

- Works with AI for all coding. Does not read code, so explain in plain words.
- Wants replies in **Banglish** (Bangla written in English letters), short and practical.
- Server: a Proxmox LXC container (Ubuntu) for now. The site must move to ordinary hosting later without code changes.

## Locked decisions (do not change without writing it in `docs/decisions.md`)

- Framework: **Laravel**. Database: **MySQL/MariaDB**. No Docker, no React, no separate Node server in production.
- UI: **Blade + Tailwind CSS + Alpine.js + Livewire**. Admin: **Filament**. Charts: **Chart.js**.
- Login: **Google** (Socialite). Phone verification by Telegram/WhatsApp is **cancelled** (owner, 2026-12-24): do not build it. **Identity: manual KYC (NID photos, live selfie, admin approves), see `docs/decisions.md` 2026-12-23.**
- Payments, phase 1: **manual**. The buyer sends money to the admin's number and submits the TrxID. The admin verifies and pays out by hand. A payment gateway comes later as a separate module.
- UI language: **Bangla by default plus English**, switchable. Digits are always English (1,500). Bangla is in everyday spoken style, using "আপনি".
- No fake data in production: no invented deals, reviews or user counts.

## Rules for code

- **Money logic lives in service classes** (for example `app/Services/Deals/`), never in controllers, Blade views or Livewire components. Every rule in `docs/03-deal-state-machine.md` needs a Pest test.
- Wrap every state change and every money-related write in a database transaction. Write an activity-log entry for every state change.
- A TrxID can be used on only one deal. Enforce it with a unique database index, not only in code.
- Deal terms are locked once the other side accepts. Fee and deadlines are copied onto the deal when it is created, so later settings changes do not affect running deals.
- Never commit secrets. `.env`, keys, database dumps and uploaded files stay out of git. Add every new setting to `.env.example` with a safe placeholder.
- All user-facing text goes in language files (`lang/bn`, `lang/en`), never hard-coded in views.
- Respect `prefers-reduced-motion`. Every page needs light and dark mode and must work at 390px width.
- Check the current Laravel, Filament and Livewire documentation before you write code against them. Versions change. Record the versions you install in `docs/decisions.md`.
- **Setup and deploy steps live in the repo** (`scripts/` and `docs/05`, `docs/06`), never only in chat. If you tell the owner to run a command, first put it in a script or a doc. When you add something the server needs (a PHP extension, a cron job, a new `.env` setting, a service), also update `scripts/setup-server.sh` and `.env.example`.
- **Run tests only with `bash scripts/test.sh` on a server.** Plain `./vendor/bin/pest` with cached config can hit the real database. `tests/TestCase.php` refuses to run unless the in-memory test database is in use.
- Small commits with clear messages. Push after every finished piece.

## Things you must not do

- NID photos only inside the encrypted private KYC storage (`KycService`). The NID number is stored only encrypted (`nid_number_enc`) plus a keyed hash (`nid_hash`, for "one NID, one account"), never as plain text, never in logs, chat or the session (`nid_number` is in `dontFlash`). Never log image contents. Do not store or log card numbers or passwords for payment accounts.
- Do not build features that hold real customers' money until `docs/04-security-and-legal.md` is satisfied and the owner confirms in writing in the roadmap.
- Do not delete or rewrite `docs/` history. Add to it.

# Roadmap and progress

Work on the first unchecked item. Tick items when done. Before you stop, update "Where I stopped" below, then commit and push.

## Gate: real money

- [ ] Lawyer consulted about licence and personal-number use (`docs/04-security-and-legal.md`)
- [ ] Owner confirmed in writing here that real customer money may be used: ______

Until both are ticked, use test money only.

## Phase 0: Plan and docs

- [x] Product spec, architecture, state machine, security and legal notes
- [x] Proxmox and any-hosting guides, design system, decisions log
- [x] Design prototypes copied to `design/prototypes/`
- [x] Pushed to GitHub

## Phase 1: Setup

- [x] Scaffold Laravel in this repo (Laravel 13.48.0, PHP 8.3)
- [x] Install Tailwind, Alpine, Livewire, Filament, Pest, Socialite, Spatie packages. Versions are in `docs/decisions.md`
- [x] Admin access: `users.is_admin`, `php artisan safedeal:make-admin`, only admins enter `/admin` (`/admin` login confirmed working by the owner on 2026-12-19; tests in `tests/Feature/AdminAccessTest.php`)
- [x] `.env.example` with placeholders for DB, Google, Telegram
- [x] Language files `lang/bn`, `lang/en`, language switcher, light and dark mode, public layout and home page (written 2026-12-19, needs `update.sh` and a look in the browser; tests in `tests/Feature/LanguageTest.php`)
- [x] Site runs on the LXC (CT 124, Laravel 13 welcome page opens in the browser). Setup is `bash scripts/setup-server.sh`

## Phase 2: Accounts

- [x] Google login (Socialite, `GoogleLoginService`). Real login confirmed working by the owner on 2026-12-20
- [x] Profile completion form (written 2026-12-20: `ProfileController`, `ProfileRequest`, `EnsureProfileComplete`, tests in `tests/Feature/ProfileTest.php`, not yet run on the server). Old line: Profile completion form
- [ ] Telegram phone verification (share contact, webhook)
- [ ] Payout method and number, rules acceptance
- [ ] Deal limits by account age (settings)

## Phase 3: Deals

- [ ] Migrations for deals, payments, payouts, messages, events, ratings, reports, settings
- [ ] `DealService` and the state machine (`docs/03-deal-state-machine.md`) with a Pest test per rule
- [ ] Create deal (buyer or seller), invite, accept, lock terms
- [ ] Deal room: status, chat, delivery, revisions (max 2), dispute, report
- [ ] Ratings and comments
- [ ] Deadlines through the scheduler (cancel, remind, allow refund or release)

## Phase 4: Manual payments

- [ ] Buyer submits method, number, TrxID (unique index)
- [ ] Admin verifies, records payout or refund with TrxID
- [ ] Money held and fee figures

## Phase 5: Admin (Filament)

- [ ] Dashboard widgets and work queue
- [ ] Deals, users (block), reports, ratings (hide), settings (fee, limits, deadlines)
- [ ] Admin two-step verification, activity log

## Phase 6: Public site

- [ ] Landing page ported from the prototype, real data only, empty states
- [ ] Rules, privacy and terms pages
- [ ] Counters (visitors, users, verified, completed deals)
- [ ] Fee calculator reads the admin setting

## Phase 7: Launch readiness

- [ ] Security checklist in `docs/04-security-and-legal.md` all ticked
- [ ] Backups and a tested restore
- [ ] Full test suite green
- [ ] Gate above ticked
- [ ] Move to real hosting (`docs/06-deploy-any-hosting.md`)

## Later

- Payment gateway module
- Instant chat (Reverb), WhatsApp verification, NID if volume needs it

## Where I stopped

Working on the LXC (CT 124): Laravel 13.48, Filament `/admin`, public home page (Bangla/English, light/dark), Google login works for real (owner tested 2026-12-20). Server setup is `bash scripts/setup-server.sh`, deploy is `bash scripts/update.sh`, first admin is `php artisan safedeal:make-admin EMAIL`, set one `.env` value with `bash scripts/set-env.sh KEY`.

Written but not yet run on the server (2026-12-20): the profile form (`/profile`) and its middleware and tests. Next: the owner runs `git pull && bash scripts/update.sh && ./vendor/bin/pest` and sends the output. Fix any failing test first. Then check `/profile` in a browser, both languages.

**Next person:**
1. Telegram phone verification: bot, share contact, webhook, `phone` unique, `phone_verified_at`. Needs the owner to create a bot with @BotFather and set `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET` with `scripts/set-env.sh`. Telegram webhooks need the public https address. Explain step by step in Banglish. After this, gate deal creation on `phone_verified_at` and `profile_completed_at`.
2. Deal limits for new accounts (settings table, Filament settings page).
3. Then Phase 3: deals and the state machine in `docs/03-deal-state-machine.md`.
4. Packages need Packagist. The Claude cloud sandbox cannot reach it, so any new Composer or npm package goes through a script run on the LXC (`scripts/install-packages.sh` is the model). Code without new packages can be pushed from anywhere. PHP tests cannot run in the sandbox (no `vendor/`): ask the owner to run `bash scripts/test.sh` and send the output.

**Test safety (2026-12-20):** the first server test run used plain `pest` with cached config, so tests ran against the real MariaDB (16 failures: CSRF 419 and extra user rows). `migrate:fresh` is blocked in production so nothing was dropped, but always use `bash scripts/test.sh` now. Check the owner's admin and Google logins still work after that run.

**Owner notes:** Proxmox `local-lvm` was 97% full and `media` 99% full on 2026-12-19. Warn the owner before storage runs out. Packagist cannot be allowed on the owner's Claude plan. The owner does not want a domain recorded in the repo or in memory: do not write it into docs.

**Still to ask the owner:** real Telegram, WhatsApp and Facebook links, and the open questions at the bottom of `docs/decisions.md`.

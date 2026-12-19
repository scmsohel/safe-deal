# Roadmap and progress

Work on the first unchecked item. Tick items when done. Before you stop, update "Where I stopped" below, then commit and push.

## Gate: real money

- [ ] Lawyer consulted about licence and personal-number use (`docs/04-security-and-legal.md`)
- [ ] Owner confirmed in writing here that real customer money may be used: ______

- [ ] Phone verification built and `SAFEDEAL_REQUIRE_PHONE_VERIFIED=true` (the owner postponed it on 2026-12-20, deals work without it until then)

Until all are ticked, use test money only.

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
- [ ] **Postponed by the owner (2026-12-20)** Telegram phone verification (share contact, webhook)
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

Working on the LXC (CT 124): Laravel 13.48, Filament `/admin`, public home page (Bangla/English, light/dark), Google login (real, owner tested), profile form (tests pass). Server setup `bash scripts/setup-server.sh`, deploy `bash scripts/update.sh`, tests `bash scripts/test.sh`, first admin `php artisan safedeal:make-admin EMAIL`, one `.env` value `bash scripts/set-env.sh KEY`.

Written but not yet run on the server (2026-12-20): admin settings (`app/Services/Settings/SettingsService.php`, `app/Filament/Pages/PlatformSettings.php`, migration for `settings`). The Filament page was written from the Filament 5 docs without being run, so expect to fix small things. Next: the owner runs `git pull && bash scripts/test.sh` FIRST (before opening `/admin`, a broken page class can break the panel), sends the output, then `bash scripts/update.sh` and opens `/admin/platform-settings`.

**Owner decision 2026-12-20:** phone verification is postponed. Telegram design is ready in mind: user opens `t.me/BOT?start=TOKEN`, bot asks "share contact", webhook checks `contact.user_id == from.id`, normalises `+8801...` to `01...`, stores `phone` (unique), `telegram_id` (unique), `phone_verified_at`. WhatsApp can be added as a second method later (user sends a code to the business number; the sender's number is verified by WhatsApp; free for the first 1,000 service messages a month per Meta pricing, check it again before building). Keep `config('safedeal.require_phone_verified')` in mind when gating deals.

**Next person:** Phase 3, deals.
1. Migrations: `deals`, `payments` (unique `trx_id`), `payouts`, `deliveries`, `deal_messages`, `deal_events`, `ratings`, `reports`, as drafted in `docs/02-architecture.md`. A deal copies `SettingsService::snapshot($amount)` at creation.
2. `app/Services/Deals/DealService` with every transition in `docs/03-deal-state-machine.md`, each in a DB transaction, each writing a `deal_events` row, each with Pest tests. Per-user limit: `new_account_deal_max` until the user has `new_account_deals` completed deals, else `deal_max`.
3. Then the deal pages (create, invite and accept, deal room with chat) and the admin screens (verify payment, payout, dispute).
4. Spatie activitylog was installed but its migration has not been published or run; do that before relying on `activity()`.
5. Packages need Packagist. The Claude cloud sandbox cannot reach it, so any new Composer or npm package goes through a script run on the LXC (`scripts/install-packages.sh` is the model). PHP tests cannot run in the sandbox (no `vendor/`): ask the owner to run `bash scripts/test.sh` and send the output.

**Owner notes:** Proxmox `local-lvm` was 97% full and `media` 99% full on 2026-12-19. Warn the owner before storage runs out. Packagist cannot be allowed on the owner's Claude plan. The owner does not want a domain written in the repo or in memory: do not write it into docs.

**Still to ask the owner:** real Telegram, WhatsApp and Facebook links, and the open questions at the bottom of `docs/decisions.md`.

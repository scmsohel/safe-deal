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
- [ ] `.env.example` with placeholders for DB, Google, Telegram
- [ ] Language files `lang/bn`, `lang/en` and a language switcher, light and dark mode
- [x] Site runs on the LXC (CT 124, Laravel 13 welcome page opens in the browser). Setup is `bash scripts/setup-server.sh`

## Phase 2: Accounts

- [ ] Google login (Socialite)
- [ ] Profile completion form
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

Done and working on the LXC (CT 124): Laravel 13.48, Filament 5 `/admin` login with an admin account, all Phase 1 packages installed. Server setup is `bash scripts/setup-server.sh`, deploy is `bash scripts/update.sh`, first admin is `php artisan safedeal:make-admin EMAIL`. Pushing from the LXC works over SSH.

**Next person (rest of Phase 1, then Phase 2):**
1. `.env.example`: add placeholders for Google (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`) and Telegram (`TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`). Set `APP_LOCALE=bn`, `APP_FALLBACK_LOCALE=en`.
2. Create `lang/bn` and `lang/en`, plus a language switcher (session or cookie based). Digits stay English.
3. Public layout in Blade + Tailwind with light and dark mode, 390px friendly, tokens from `docs/07-design-system.md`.
4. Then Phase 2 (Google login). The owner must create a Google OAuth client first and put the keys in `.env` on the server. Explain this to the owner step by step in Banglish.
5. Packages need Packagist. The Claude cloud sandbox cannot reach it, so any new Composer or npm package must go through a script run on the LXC (see `scripts/install-packages.sh` as the model). Code that needs no new package can be written and pushed from anywhere, then deployed with `update.sh`. You cannot run PHP tests in the sandbox without `vendor/`: ask the owner to run `./vendor/bin/pest` and send the output.

**Owner notes:** Proxmox `local-lvm` was 97% full and `media` 99% full on 2026-12-19. Warn the owner before storage runs out. Packagist is not allowed in the owner's Claude plan, so installs go through the LXC.

**Still to ask the owner:** real Telegram, WhatsApp and Facebook links, and the open questions at the bottom of `docs/decisions.md`.

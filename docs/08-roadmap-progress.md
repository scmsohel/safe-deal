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
- [x] Admin access: `users.is_admin`, `php artisan safedeal:make-admin`, only admins enter `/admin` (written 2026-12-19, tests in `tests/Feature/AdminAccessTest.php`, not yet run on the server)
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

Laravel 13.48.0 is scaffolded and pushed (commit `f450e97`). Docs and prototypes are in place. No Safe Deal feature exists yet.

The owner's Proxmox LXC (CT 124, hostname `safe-deal`, Ubuntu 24.04) has nginx, MariaDB, PHP 8.3, Git and Composer installed, and the repo cloned at `/home/deploy/safe-deal` (user `deploy`). Pushing from there uses SSH (`git@github.com:scmsohel/safe-deal.git`). The Claude cloud sandbox cannot reach Packagist, so run `composer` and `npm` on the LXC, not in the sandbox.

**Next person:**
1. The LXC site is up (done 2026-12-19). Later updates: `bash scripts/update.sh`.
2. Run `bash scripts/install-packages.sh` on the LXC (Filament 5 with Livewire, Socialite, Spatie packages, Pest, Node build). It writes `docs/installed-versions.txt` and pushes. Then copy those versions into `docs/decisions.md`. Original list: install Livewire, Filament, Tailwind/Alpine (Vite), Pest, Socialite, Spatie packages. Check each one's current docs first. Record versions in `docs/decisions.md`.
3. Add `lang/bn`, `lang/en` and the language switcher.
4. Update `.env.example` for every new setting.

**Owner notes:** the Proxmox `local-lvm` thin pool was 97% full and `media` 99% full on 2026-12-19. The first container hit a read-only filesystem after a host restart. Warn the owner before storage runs out.

**Still to ask the owner:** real Telegram, WhatsApp and Facebook links, and the open questions at the bottom of `docs/decisions.md`.

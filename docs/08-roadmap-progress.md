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

- [ ] Scaffold Laravel in this repo (`composer create-project`, check the latest version and PHP requirement first)
- [ ] Install Tailwind, Alpine, Livewire, Filament, Pest, Socialite, Spatie packages. Record versions in `docs/decisions.md`
- [ ] `.env.example` with placeholders for DB, Google, Telegram
- [ ] Language files `lang/bn`, `lang/en` and a language switcher, light and dark mode
- [ ] Create the LXC and run the site there (`docs/05-proxmox-lxc-setup.md`)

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

All documentation and the three design prototypes are in the repo. No Laravel code exists yet.

**Blocked on 2026-12-19:** the Claude cloud sandbox cannot reach `repo.packagist.org` (HTTP 403), so `composer create-project` fails there. Do not try workarounds. Scaffold from a place that can reach Packagist: the owner's Ubuntu LXC (see `docs/05-proxmox-lxc-setup.md`, steps 1 to 3), or any assistant session with Packagist allowed.

**Next person:** start Phase 1. Check the current Laravel docs for the latest version and PHP requirement. In a temp folder run `composer create-project laravel/laravel lvtmp`, then copy its contents into the repo root. Keep `docs/`, `design/`, `CLAUDE.md`, `README.md` and merge `.gitignore` (do not overwrite). Commit and push, then tick the items above.

**Owner status:** Ubuntu 24.04 chosen over Debian. The owner was creating the LXC on Proxmox (2 cores, 2 GB RAM, 20 GB, unprivileged). Not yet confirmed done.

**Still to ask the owner:** real Telegram, WhatsApp and Facebook links, and the open questions at the bottom of `docs/decisions.md`.

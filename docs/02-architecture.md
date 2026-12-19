# Architecture

## Stack

| Layer | Choice | Notes |
|---|---|---|
| Framework | Laravel (latest stable at install time) | Check the PHP version it needs before installing. Record the installed versions in `docs/decisions.md`. |
| Database | MySQL or MariaDB | Both work. Common on cheap hosting. |
| Pages | Blade + Livewire | Chat, countdowns and deal status update without full reload (Livewire polling). |
| Styling | Tailwind CSS | Light and dark mode through CSS variables, see `docs/07-design-system.md`. |
| Small interactions | Alpine.js | Tabs, dropdowns, the clickable "How it works" steps. |
| Admin | Filament | Same Livewire stack as the website. |
| Charts | Chart.js | Filament chart widgets also use it. |
| Google login | Laravel Socialite | |
| Phone verification | Telegram Bot API | Bot asks the user to share contact, webhook confirms the number. WhatsApp fallback later. |
| Deadlines | Laravel scheduler + database queue | One cron line on the server runs `php artisan schedule:run` every minute. |
| Activity log, roles, backup | Spatie packages | `laravel-activitylog`, `laravel-permission`, `laravel-backup`. Check current versions first. |
| Tests | Pest | |
| Build | Vite | Build assets before deploying. The server does not need Node in production if `public/build` is committed or built in CI. |

Not used on purpose: Docker, React/Vue, a separate Node API, WebSockets (Laravel Reverb can be added later if chat must be instant), GSAP and ECharts (optional later).

## Folder plan

```
app/
  Models/                 User, Deal, Payment, Payout, Rating, Report, DealMessage, DealEvent
  Services/
    Deals/                DealService (create, accept, cancel), PaymentService, DeliveryService,
                          DisputeService, PayoutService, DeadlineService
    Verification/         TelegramVerificationService
  Http/Controllers/       thin controllers
  Livewire/               DealRoom, Chat, DealList, Profile forms
  Filament/               Admin resources, widgets, settings page
  Console/Commands/       deadline processing (called from the scheduler)
config/
database/migrations/
lang/bn, lang/en
resources/views/          Blade pages and components
tests/Feature, tests/Unit Pest tests, one per rule in the state machine
docs/  design/
```

## Pages

Public: home, rules (prohibited items, terms, privacy), login.
User: profile and verification, dashboard (my deals, "needs your action" first), new deal, deal room, public profile.
Admin (Filament): see `docs/01-product-spec.md`.

## Database draft

Money is stored as an integer number of taka for the first version (no fractions). **Decide before the first migration** whether to store poisha instead, and write it in `docs/decisions.md`.

| Table | Important columns |
|---|---|
| `users` | id, google_id, name, username (unique), email, avatar_url, phone (unique), phone_verified_at, district, facebook_url, payout_method, payout_number, payout_verified_at, rules_accepted_at, blocked_at, is_admin |
| `deals` | id, creator_id, buyer_id, seller_id, title, category, description, terms, amount, fee_amount, state, revisions_used, due_at, state_changed_at, report_flag, settings snapshot (pay/verify/deliver/check hours), accepted_at, completed_at |
| `payments` | id, deal_id, method, from_number, trx_id (**unique**), status (submitted, verified, rejected), verified_by, verified_at |
| `payouts` | id, deal_id, type (seller_payout or buyer_refund), to_method, to_number, amount, trx_id, paid_by, paid_at |
| `deliveries` | id, deal_id, body, created_at |
| `deal_messages` | id, deal_id, user_id, body, attachment_path, created_at |
| `deal_events` | id, deal_id, actor_id, event, from_state, to_state, note, created_at (the visible deal log) |
| `ratings` | id, deal_id, rater_id, ratee_id, stars, comment, hidden_at, unique(deal_id, rater_id) |
| `reports` | id, deal_id, reporter_id, reason, handled_at |
| `settings` | key, value (fee_percent, fee_minimum, deal_max, new_account_deal_max, pay_hours, verify_hours, deliver_hours, check_hours, max_revisions, payment_number) |
| `activity_log` | from the Spatie package, records admin and user actions |
| `site_visits` | day, count (for the visitor counter, no personal data) |

Index: `deals(state, due_at)` for the deadline job. `payments.trx_id` unique.

## Security basics

- Policies on every model: a user can see a deal only if they are the buyer, the seller or an admin.
- Phone and payout numbers are never shown to the other side of a deal. Only the admin sees them.
- Upload checks: allowed types and size limit, stored outside the public folder, served through an authorised route.
- Rate limits on login, TrxID submission, chat and reports.
- Admin accounts require two-step verification. Admin actions are logged.
- HTTPS only. Secrets only in `.env`.

More in `docs/04-security-and-legal.md`.

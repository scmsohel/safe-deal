# Decisions log

Add new entries at the bottom. Do not rewrite old ones. If you change a locked decision, write why here first.

## 2026-12 Stack: Laravel

Laravel (PHP) with Blade, Tailwind, Alpine, Livewire, Filament, Chart.js, MySQL/MariaDB.

Why: Filament gives a complete admin panel for free. Laravel has built-in security (CSRF, validation, hashing, policies), database transactions for money logic, a scheduler for deadlines, and a Socialite package for Google login. It runs on any cPanel or VPS host, which makes the later move from Proxmox simple. One codebase, no separate API server.

Rejected: Node.js/TypeScript (more parts to build and host), React/Vue single-page app (doubles the codebase and loses Filament), Docker (not needed), GSAP, Reverb and ECharts (can be added later if needed).

## 2026-12 Payments: manual first

The buyer sends money to the admin's number and submits the TrxID. The admin verifies and pays out by hand. A payment gateway is a later module.

Legal risk is serious. See `docs/04-security-and-legal.md`. Real customer money needs the owner's written confirmation in the roadmap.

## 2026-12 Accounts: Google login, Telegram phone check, no NID

Both buyer and seller must be verified. Free verification through Telegram "share contact". WhatsApp as a second option later.

## 2026-12 Launch fee: 0%, changeable

The admin can change the fee percent, minimum fee, limits and all deadlines. Values are copied onto each deal when it is created.

## 2026-12 Languages

Bangla by default and English, switchable. English digits always. Everyday Bangla with "আপনি".

## 2026-12 Hosting

Build on an Ubuntu LXC on the owner's Proxmox. Move later to a VPS or cPanel. The domain is on Cloudflare DNS only. Cloudflare is not part of the application.

## 2026-12-20 Phone verification postponed

The owner chose to build phone verification later. Deals can work without it for now (`SAFEDEAL_REQUIRE_PHONE_VERIFIED=false`). It is a gate before real money: see `docs/08-roadmap-progress.md`. Telegram first, WhatsApp as a second method.

## 2026-12-20 Deal rules chosen while building DealService

- Minimum deal is 50 taka (spec value; the settings default was 100 before).
- Invitations last 7 days (`invite_days` setting, 1 to 60). After that the deal is cancelled by the scheduler.
- `payments.trx_id` is nullable and unique. When the admin rejects a payment the id moves to `rejected_trx_id`, so the buyer can submit it again. Payout and refund TrxIDs are also unique and cannot reuse a payment TrxID.
- After a rejected payment the buyer gets a fresh pay window (`pay_hours`). Only an admin can cause this.
- One payout row per deal and type (unique index), so a deal cannot be paid twice.
- Admin cannot cancel a deal in the `verify` state: reject the payment first. Cancelling a deal where money is held moves it to `refund` (full amount back).
- Late deliveries and late buyer checks never change state by themselves. The buyer may ask for a refund (deliver) and the admin may release (check).
- Deal history lives in `deal_events` (actor null = the system). Spatie activitylog is not used for deals.

## 2026-12-20 Real-time with Laravel Reverb (owner asked for it)

- Deal pages update instantly through Laravel Reverb (WebSocket, PHP, no Node server in production). Packages: `laravel/reverb`, and `laravel-echo` + `pusher-js` only to build the browser bundle.
- Private channels only: `deal.{code}`, `user.{id}`, `admins`. The event `DealUpdated` carries no data; the browser fetches the new content over the normal page request.
- Real-time is **optional**. `DealBroadcaster` sends only when `BROADCAST_CONNECTION=reverb`, and a failure is logged and ignored, so a stopped Reverb never blocks a deal action. Pages keep a polling safety net (30 seconds with real-time, 4 seconds without).
- The browser uses `window.location` for host and port, so no domain is written in the repo. nginx proxies `/app/` to Reverb on `127.0.0.1:8080`.
- Hosting note: real-time needs a long-running process (systemd on the LXC, `scripts/setup-realtime.sh`). On shared hosting that cannot run one, leave `BROADCAST_CONNECTION=log` and the site works with polling.
- Reverb needs the Reverb package from Packagist, so it is installed on the server with `scripts/install-realtime.sh`.

## 2026-12-21 Inviting a person by username (owner asked)

- When a deal is created, the creator can pick the other person by typing a username or a name. Suggestions show name, @username, district, completed deals, average rating and a Verified badge. Only real data is shown ("New user" when there are no completed deals).
- The picked person is stored as `deals.invitee_id`. Only they can open, accept or decline the deal; it shows in their deal list with "Your turn". Anyone else gets 404, even with the link. The link still works for the invited person.
- Leaving the box empty keeps the old way: a link that anyone can open.
- The amount must fit the invited person's limit (new accounts have the lower limit), checked when the deal is created or its amount is edited.
- The Verified badge needs `users.phone_verified_at`. The column exists now, but nothing sets it until phone verification is built, so nobody has the badge yet.
- Search needs a finished profile, hides blocked users and yourself, needs 2 or more letters, and returns at most 8 people. Searching exposes name and username to any logged-in user with a finished profile; revisit if privacy becomes a concern.

## Manual sign-up and login (2026-12-21, owner asked)

- Changes the locked line "Login: Google". Google login stays; people can now also sign up with name, username, email, phone number and a password, and log in with email or username plus password. Pages: `/login`, `/register` (the route name `login` is now the login page, Google is `auth.google`).
- Rules in `App\Services\Auth\ManualAuthService`; sign-up input in `App\Http\Requests\RegisterRequest`. Password: 8 to 64 characters, typed twice, hashed by the model. Phone: Bangladeshi mobile, cleaned (Bangla digits, spaces, +88), one account per number (unique index `users.phone`). Reserved usernames (`config('safedeal.reserved_usernames')`, also checked in the profile form).
- Login: 5 wrong tries for one name from one address wait a minute (`RateLimiter`), plus a route throttle. A wrong name and a wrong password give the same message.
- The email of a manual account is NOT verified (no mail sending yet) and the phone is not verified (postponed). Risk: somebody signs up with an email that is not theirs. Safe handling: when the real owner logs in with Google and the account has an unverified email and a password (and is not an admin), `GoogleLoginService` removes that password. Real money still needs phone verification first (gate in the roadmap).
- No "forgot password" yet (no mail sending). Until then a person who lost the password can log in with Google if the email matches. Decide before launch: email reset (needs SMTP) or Telegram code.

## Forgot password with an emailed code (2026-12-21, owner asked)

- `/forgot-password` asks for the account email and mails a 6-digit code; `/reset-password` takes email, code and a new password. Rules in `App\Services\Auth\PasswordResetService`, table `password_reset_codes` (only a hash of the code is stored).
- Code works 15 minutes, once; a new code replaces the old one; 5 wrong tries kill it; one code a minute and 5 an hour per email; route throttles on top. The page gives the same answer for an unknown email. A broken mail server never shows an error page (logged instead).
- A good reset marks the email as verified (the person could read that mailbox), ends "keep me logged in" cookies, and also lets a Google-only account set a password.
- Needs outgoing email: `bash scripts/setup-mail.sh`, see `docs/10-email-setup.md`. Until then mail goes to the log only.
- This closes the "no forgot password" gap noted in the manual login entry above. Telegram codes can be added later next to it.

## Chat presence and seen (2026-12-21)

- Online status is simple: `users.last_seen_at`, written at most once a minute by middleware, online = active in the last 2 minutes. No Reverb presence channels, so it also works with polling only and needs no extra server part.
- "Seen" uses `deal_chat_reads` (last read message id per person per deal). Reading is recorded only when the chat box is open (`?read=1`), not on every page load.
- Everyone in a deal can see when the other side was last active. Revisit if privacy becomes a concern.

## Identity check (KYC) with NID photos (2026-12-23, owner asked)

CHANGES two earlier rules: "No NID check" (accounts decision above, `CLAUDE.md`, `docs/04-security-and-legal.md`) and "do not store NID numbers". The owner decided to check identity by hand.

- The person sends: NID front photo, NID back photo, a live selfie, full name, birth date (18+), mobile number. Status: none, pending, verified, rejected (with a reason, can send again).
- The admin reviews at `/kyc-review` (admin only) and approves or rejects. Approved people get the blue seal. The rule "only verified people can open or accept deals" is behind `SAFEDEAL_REQUIRE_KYC` (default false, so test-money work is not blocked). Turn it on before real money.
- Safeguards that go with this decision (do not weaken them): images are encrypted with the app key (`Crypt`) in private storage (`storage/app/private/kyc`, never `public/`), served one by one only to an admin with `no-store`; the NID number (owner asked for the input field, 2026-12-23, this CHANGES the earlier "never store NID numbers") is stored only encrypted with the app key (`nid_number_enc`) plus a keyed HMAC hash (`nid_hash`) so one NID cannot be used on two accounts; never plain, never in logs, chat or the session; `nid_number_enc` is erased with the images by the purge, the hash stays; images are deleted `SAFEDEAL_KYC_KEEP_DAYS` (90) days after the decision by `safedeal:purge-kyc-images` (daily); the details (name, birth date, phone, decision) stay for records. Phone numbers stay admin-only.
- Backups: a database or storage backup now holds sensitive data. Encrypt backups and keep `APP_KEY` safe and separate. If `APP_KEY` is lost the images cannot be read.
- Legal: before launch a lawyer must confirm the rules for keeping NID copies and the privacy policy wording (Bangladesh data protection). The privacy page must say what is stored, why and for how long.
- A web page cannot prove a selfie is "live". The selfie field opens the phone camera, and the admin judges. A real liveness check would need a paid service.
- The blue seal now means "KYC verified (or phone verified later)": `User::isVerified()`.

## Versions installed

- 2026-12-19: Laravel Framework 13.48.0 (requires PHP ^8.3), PHP 8.3.6, Ubuntu 24.04.5 LTS, Composer from getcomposer.org. Laravel's default `.env.example` uses SQLite and the `database` session driver. Change `DB_*` to MariaDB when the database is set up.
- 2026-12-19 installed: Filament 5.12.7, Livewire 4.4.13 (comes with Filament; Alpine is bundled inside Livewire), Socialite 5.33.0, spatie/laravel-activitylog 4.12.3, spatie/laravel-permission 8.6.5, spatie/laravel-backup 10.3.3, Pest 4.7.8 (PHPUnit 12.5.33), Tailwind CSS 4.3.5, Vite 8.4.4, Node 22.24.0, MariaDB 10.11.14. Full list: `docs/installed-versions.txt`.
- Not installed yet: Chart.js (add when the first chart is built).

## Open questions

- Who pays send-money and cash-out charges on payouts
- Account recovery if a user loses their Google account or phone
- Money stored as taka integer or poisha
- Real contact links (Telegram, WhatsApp, Facebook) and the owner's photos
- Lawyer's advice on licence and the personal-number question

## Phone verification cancelled (2026-12-24, owner decided)

CHANGES the earlier "Telegram phone check" and "build phone verification later" decisions. The owner keeps manual NID verification (KYC) and will not use Telegram or WhatsApp phone verification. Do not build it. Identity is the manual KYC check (`/verify`, admin approves). The blue seal and the seller rules (`docs/08-roadmap-progress.md`, seller rules plan) depend on KYC only. `SAFEDEAL_REQUIRE_PHONE_VERIFIED` stays false and unused; it can be removed later.

## Telegram alerts for the admin (2026-12-25, owner asked)

A Telegram bot tells ONLY the admin what happens (sign-ups, deals, payments, problems). This does not bring back Telegram phone verification (cancelled 2026-12-24). Token and chat id live in `.env` (`TELEGRAM_BOT_TOKEN`, `TELEGRAM_ADMIN_CHAT_ID`), set by `scripts/setup-telegram.sh`; the token is never logged or sent. Messages are in Bangla, contain no phone numbers, NID data or passwords, and are sent after the database commit; a failure never breaks the site. Steps and ideas: `docs/11-telegram-alerts.md`.

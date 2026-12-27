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
- [x] Payout method and number, rules acceptance (in the profile form)
- [x] Deal limits by account age (`DealService::maxAmountFor`)

## Phase 3: Deals

- [x] Migrations for deals, payments, payouts, messages, events, ratings, reports, settings (run on the server 2026-12-20)
- [x] `DealService` and the state machine with a Pest test per rule (written 2026-12-20: `app/Services/Deals/DealService.php`, `tests/Feature/DealServiceTest.php`; NOT yet run on the server)
- [x] Create deal (buyer or seller), invite link `/d/{code}`, accept, edit terms before acceptance (written 2026-12-20, not yet run on the server)
- [x] Deal room: status, chat, delivery, fix requests, dispute, report (`resources/views/deals/`, `DealController`; not yet run on the server)
- [x] Ratings and comments (one per side, after done)
- [x] Deadlines through the scheduler: `safedeal:process-deadlines` every minute (cancel unpaid and expired invites, remind late verification). Deliver and check deadlines change nothing by themselves

## Phase 4: Manual payments

- [x] Buyer submits method, number, TrxID (unique index)
- [x] Admin verifies, records payout or refund with TrxID (done inside the deal room page for admins)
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

Working on the LXC (CT 124): Laravel 13.48, Filament `/admin`, public home page (Bangla/English, light/dark), Google login (real), profile form, admin settings page (`/admin/platform-settings`, tests pass, owner ran `update.sh`). Server setup `bash scripts/setup-server.sh`, deploy `bash scripts/update.sh`, tests `bash scripts/test.sh` (it now clears route and view caches too), first admin `php artisan safedeal:make-admin EMAIL`, one `.env` value `bash scripts/set-env.sh KEY`.

**Done 2026-12-20 (deal backend):** tables migrated on the server. `DealService` with every transition, `ProcessDealDeadlines` command scheduled in `routes/console.php`, `lang/{bn,en}/deal.php` (categories, states, error messages by reason code), `tests/Feature/DealServiceTest.php`. The service and tests were written in the cloud sandbox, which has no `vendor/`, so they have never been run. Expect small test fixes.

**Done 2026-12-20 (deal pages):** `app/Http/Controllers/DealController.php` (thin, calls `DealService`), routes in `routes/web.php` (`/deals`, `/deals/new`, `/d/{code}`, `/d/{code}/edit`, `POST /d/{code}/{action}`), views in `resources/views/deals/` and `components/deals/`, texts in `lang/{bn,en}/room.php`, tests in `tests/Feature/DealPagesTest.php`. Admins do verify, payout, refund, dispute decision, release, extend and cancel inside the same deal page (admin tools). Written without running (no `vendor/` in the sandbox).

**2026-12-20 later:** the owner tried the flow and said it is fine, but pages did not update by themselves. Added auto refresh: `GET /d/{code}/pulse` and `GET /deals/pulse` return a small version hash, and `resources/views/components/auto-refresh.blade.php` polls every 4 seconds, swaps the `#live-content` area in place when the hash changes (full reload only as a fallback), and shows a "refresh" bar instead if the user is typing. This is polling, not push. Instant chat (Reverb) stays in "Later". Also added "your turn" marks in the deal list (`Deal::needsAction`).

**Invite by username (2026-12-21, owner asked):** `deals.invitee_id`, `GET /users/search`, `UserCardService`, picker in `resources/views/deals/create.blade.php`, rules in `DealService::checkInvitee`. See `docs/decisions.md`. The Verified badge waits for phone verification (`users.phone_verified_at`). Written without running (migration `2026_12_21_000100`).

**Chat bubble (2026-12-20, owner asked):** the deal chat is now a floating live-support style bubble at the bottom right (`resources/views/components/deals/chat.blade.php`, Alpine). It sits outside `#live-content`, so page refreshes never close it. Endpoints: `GET/POST /d/{code}/messages` (JSON). New messages arrive through the real-time event `deal-live-push` (fired by `auto-refresh`), with polling as a safety net (3s open, 8s closed, 30s when real-time is on). Unread badge uses `localStorage` per deal. The old form action `message` is gone. Chat is not shown to a stranger who only sees an invitation.

**Forgot password (2026-12-21, owner asked):** emailed 6-digit code. `PasswordResetController`, `PasswordResetService`, mail `App\Mail\PasswordResetCode`, views `auth/forgot`, `auth/reset`, `emails/password-reset-code`, migration `2026_12_21_000400`, tests `tests/Feature/PasswordResetTest.php`, command `safedeal:test-mail`, script `scripts/setup-mail.sh`, doc `docs/10-email-setup.md`. Written without running. The owner still has to pick a mail service and run `bash scripts/setup-mail.sh`; until then codes only go to `storage/logs/laravel.log`. Order: `git pull && bash scripts/test.sh && bash scripts/update.sh && bash scripts/setup-mail.sh`.

**Manual sign-up and login (2026-12-21, owner asked):** `/register` (name, username, email, phone, password twice) and `/login` (email or username + password, remember me, Google button on both pages when Google is set up). Code: `ManualAuthController`, `ManualAuthService`, `RegisterRequest`, views in `resources/views/auth/`, `users.phone` (migration `2026_12_21_000300`), tests in `tests/Feature/ManualAuthTest.php`, texts in `lang/{bn,en}/account.php`. After sign-up the person lands on the profile form (district, payout number, rules); the payout number box starts with their phone. Header shows "Log in" and "Sign up" (on a phone only "Sign up" plus the menu entry). Safety notes and the missing "forgot password" are in `docs/decisions.md`. Written without running. Owner order: `git pull && bash scripts/test.sh && bash scripts/update.sh`. Not built: password reset, email verification, changing email/phone/password inside the account.

**Chat header redo (2026-12-21, owner asked):** the owner did not like the solid green chat header. Now the chat box header shows the other person (initial, name, @username), a green (online) or grey dot, "Online" or "Last seen N min ago", and the deal title. The admin sees both sides. Under my newest message that the other side read it shows "Seen" with the time. Message bubbles use the old card look again (light brand fill for mine, surface fill for theirs). How it works: `users.last_seen_at` (middleware `TouchLastSeen`, at most one write a minute; online means active in the last 2 minutes), table `deal_chat_reads`, `App\Services\Deals\ChatPresence`, `GET /d/{code}/messages?read=1` marks read while the box is open (the response also carries `title`, `peers`, `peer_read_id`). Written without running (migration `2026_12_21_000200`, new test in `DealPagesTest`). Owner must run `git pull && bash scripts/test.sh && bash scripts/update.sh`.

**Real-time (2026-12-20, owner asked):** Laravel Reverb. Code is in `app/Events/DealUpdated.php`, `app/Broadcasting/DealBroadcaster.php`, `routes/channels.php`, `resources/js/app.js`, `resources/views/components/auto-refresh.blade.php`. Server scripts: `scripts/install-realtime.sh` (composer, npm, `reverb:install`, then calls `scripts/setup-realtime.sh`: .env keys, nginx `/app/`, systemd `safedeal-reverb`). Written without running. Owner order: `git pull && bash scripts/test.sh && bash scripts/install-realtime.sh && bash scripts/update.sh`. If `reverb:install` changed `bootstrap/app.php` or `routes/channels.php`, check the diff before committing: our versions must stay (channel rules in `DealBroadcaster::canListen`). Installed on the server 2026-12-21 (the script publishes the config files itself when `reverb:install` does not). Reverb allowed_origins is still `*` in `config/reverb.php`: private channels need the logged-in session, but tighten it to the site address before launch.

**Landing page redesign (2026-12-22, owner said the site looks "classic" and wanted modern, minimal, light animation):** new home page with 13 sections following `design/prototypes/website-demo.html` (hero with CSS mock, trust strip, live counters, problem/solution, how-it-works tabs, money journey, uses, safety, fee calculator, recent deals and reviews, FAQ, contact, CTA). Shared header and footer in `resources/views/components/layouts/app.blade.php` were redone too. Real data only: `App\Services\Public\HomeData` (cached `SAFEDEAL_HOME_CACHE_SECONDS`, zero counters hidden, usernames masked, empty states). Styles in plain CSS `resources/css/landing.css` (`sd-*` classes, reveal fade only, reduced motion respected), count-up and reveal in `resources/js/app.js`, icons in `components/sd-icon.blade.php` (use `<x-sd-icon>`; plain `<x-icon>` clashes with the Blade Icons package that Filament installs), texts in `lang/{bn,en}/home.php` (regenerated, old keys gone). Telegram, WhatsApp and Facebook links come from `/admin/platform-settings` ("contact" section); the card shows only for links that are set. Written without running Laravel or Tailwind (sandbox has no `vendor/`). Only a browser render of the Blade output was checked at 1280px and 390px (no sideways scroll), so expect small fixes. Tests: `tests/Feature/HomePageTest.php`, `LanguageTest` uses `hero_title_a`. Owner order: `git pull && bash scripts/test.sh && bash scripts/update.sh`, then look at `/` on a phone width, in dark mode and in English, then fill the contact links. NEXT: give login, register, profile, dashboard and the deal pages the same modern look (cards, spacing, buttons from `landing.css`), still 390px, light and dark. Rules, privacy and terms pages are not built, so there are no links to them.

**App pages restyled (2026-12-22, owner said "baki gula koro"):** login, register, forgot, reset, profile, dashboard, deal list, deal create/edit, deal room now use shared classes from `resources/css/ui.css` (`sd-page` soft glow, `sd-rise` fade-in on load, `sd-panel`, `sd-input`, `sd-chip*`, `sd-deal`, `sd-btn*` from landing.css). Deal state badge and action buttons (`components/deals/badge`, `action`) use them too. `#live-content` pages (list, room) have no entrance animation on purpose, because auto-refresh swaps that area. Logic untouched. Written without running or looking at it in a browser: owner must check each page at 390px, light and dark. Not restyled yet: chat bubble, `_panel` inner boxes (only buttons and radius), Filament admin (its own theme).

**Invitee search by phone (2026-12-22, owner asked):** `GET /users/search` also matches a FULL mobile number (any format, `RegisterRequest::cleanPhone`), never part of one, and never returns the number (no number collecting). Results show avatar, name, @username, deals done, rating chip and the Verified chip (Verified still needs phone verification, postponed). Test in `DealPagesTest`. Not run.

**Who pays the fee (2026-12-22, owner asked):** the deal creator picks buyer / seller / 50-50 on the create page, with a live calculator (amount, fee, each share, what the buyer sends, what the seller gets). Column `deals.fee_payer` (migration `2026_12_22_000100`, default `seller` for old deals), validated in `DealService::cleanTerms` (reason `bad_fee_payer`), set at create and while editing in the invite state, locked after accept like all terms. Maths in `Deal`: `feeBuyerShare()` (split: buyer takes the extra taka of an odd fee), `feeSellerShare()`, `buyerPayAmount()` = amount + buyer share, `sellerPayoutAmount()` = amount - seller share. The buyer's pay box, the admin's verify box and the refund box use `buyerPayAmount()`. DECISION FOR THE OWNER TO CONFIRM: a refund returns everything the buyer paid, fee included (no fee is kept on a refund). The admin is not yet checked against the real amount in the payment form (manual check only). Tests added to `DealServiceTest`; not run.

**Verified seal (2026-12-22):** `<x-verified-badge :on=...>` (blue seal when `phone_verified_at` is set, grey when not) beside names in the deal room, dashboard and invite picker. Nobody is blue yet because phone verification is postponed.

**Set or change password in the profile (2026-12-23, owner asked):** `PUT /profile/password` (`AccountPasswordController`, `AccountPasswordService`). A Google-only account (no password) sets one without a current password, so it can log in with username or email + password; an account with a password must give the current one (5 wrong tries per minute per user+IP, then blocked). Remember token is rotated. Card at the bottom of `/profile`. Tests: `tests/Feature/AccountPasswordTest.php`. Not run. Note: other devices' sessions stay logged in (no `AuthenticateSession` yet).

**Identity check / KYC (2026-12-23, owner asked):** `/verify` (person: NID front and back, live selfie, name, birth date 18+, phone), `/kyc-review` (admin list, images, approve, reject with reason). Code: `KycController`, `KycReviewController`, `App\Services\Kyc\KycService` (encrypted images in private storage, purge), `KycSubmission`, `users.kyc_status`/`kyc_verified_at` (migration `2026_12_23_000100`), command `safedeal:purge-kyc-images` (daily), `lang/{bn,en}/kyc.php`, tests `tests/Feature/KycTest.php`, `User::isVerified()` drives the blue seal. Deal gate: `SAFEDEAL_REQUIRE_KYC` (false for now). Photos are shrunk to 1600px in the browser before upload. OWNER MUST RUN ON THE SERVER: `bash scripts/setup-uploads.sh` (allows bigger uploads; new servers get it from `setup-server.sh`). Written without running. Decision, safeguards and legal notes: `docs/decisions.md`. TODO: lawyer check of NID storage and the privacy page; encrypted backups; notify the person by email when decided; admin queue count badge; selfie liveness would need a paid service.

**Next person:**
1. Ask the owner to run `git pull && bash scripts/test.sh` and send the output. Fix failing tests first (the pages are new; Blade errors are possible). Then `bash scripts/update.sh` (builds Tailwind for the new classes). Then the owner sets the admin payment numbers at `/admin/platform-settings`, and tries a full test-money deal with two Google accounts.
2. Look at the pages in the browser at 390px width, light and dark, Bangla and English. Fix anything ugly.
3. Admin (Filament): a "needs the admin" queue widget (verify, payout, refund, dispute, overdue), users block/unblock (`users.blocked_at`), reports list (`reports`), hide rating comment (`ratings.hidden_at`). The deal page already holds the admin actions.
4. In-app notifications or email for "your turn" (nothing tells a user that the other side acted yet). Telegram notifications are a good fit once the bot exists.
5. Spatie activitylog migration is still not published. Deal history uses `deal_events`.
6. Phone verification is postponed (`docs/decisions.md`); `config('safedeal.require_phone_verified')` is already checked in `DealService`. It must be on before real money.
7. Packages need Packagist. The Claude cloud sandbox cannot reach it, so a new Composer or npm package goes through a script run on the LXC (`scripts/install-packages.sh`).

**Owner notes:** Proxmox `local-lvm` was 97% full and `media` 99% full on 2026-12-19. Warn the owner before storage runs out. The owner does not want a domain written in the repo or in memory: do not write it into docs.

**Still to ask the owner:** who pays send-money and cash-out charges, account recovery, real Telegram, WhatsApp and Facebook links, lawyer's advice (see `docs/decisions.md`).

**Home page picture layout (2026-12-22, owner asked):** the drawn mock screens are replaced by picture boxes (`<x-home-image>`): `hero`, `who`, `step-open`, `step-pay`, `step-deliver`, `step-release`. Files go in `public/images/home/` (sizes in its README); a box turns into the picture when the file exists. New "who it is for" section; the four steps are picture and text rows; "recent" is hidden until there is a finished deal or a review. Checked only with a hand-made static preview (no Laravel in the sandbox): tests not run, header and footer not previewed. Pictures added 2026-12-23 (converted to webp, about 100 KB each; the web address drawn in `step-pay` was painted out). NEXT: owner checks the live page.

**Header (2026-12-23, owner asked):** one flag button for the language (`<x-flag>`), "New deal" button (only "+" on phones), and a profile picture with the verified seal that opens My deals, Profile, Log out. Previewed only as a static copy; tests not run. The seal stays grey for everyone until phone verification is built.

**Header (2026-12-23, owner asked):** language button is text (BN/EN) again, smaller "New deal", menu centred, the section on screen is underlined in the menu (`resources/js/app.js`). Checked on a static copy only.

**Counters (2026-12-23, owner asked):** the big green counter box is gone; users, verified users and completed deals are small chips under the payment line. A zero is shown (verified stays 0 until phone verification exists). Not tested on Laravel.

**Deal page layout (2026-12-23, owner asked to see it first):** white head card with "Deal ID" copy button, "what is happening now" box, money list, only the other party shown (admin and visitors see both), history in a side column. Not run on Laravel.

- Profile card: logged-in members only, page `/u/{username}` with QR code and image download, "My card" menu link, shown for the other party on the deal page. Phone appears only if the member turns it on (off by default). Not yet run on a Laravel install.
- Mobile number: part of the profile form and required. The first number is saved at once (as at sign-up); a change applies only after an admin approves at `/phone-review`. The Verified seal needs both an approved NID check and a mobile number. The profile card is under "My card" only.
- Profile card page lists the member's reviews (not hidden ones). Profile page uses two columns on computers.
**KYC form v2 (2026-12-23, owner asked):** `/verify` now has an NID number field (10, 13 or 17 digits; Bangla digits accepted), photo tiles with preview instead of the native file boxes, shorter texts. New migration `2026_12_23_000200` (`kyc_submissions.nid_number_enc`, `nid_hash`). Same NID cannot be pending or verified on two accounts (`nid_used`). Admin sees the number on the review page. Purge erases the number but keeps the hash. Written without running Laravel: NEXT person asks the owner to run `git pull && bash scripts/test.sh && bash scripts/update.sh`, fix failures, then look at `/verify` at 390px, light and dark.
- New deal page uses two columns on computers.
- Loading screen with the logo (`x-splash`), shown once per browser tab.

**Seller rules plan (2026-12-23, owner asked; buying gets NO verify rules; do ONE step per session, in order, tick when done):**
- [x] 1. How many deals an unverified person may take as SELLER. Setting `unverified_seller_deals` (default 3, admin edits it in `/admin/platform-settings`; 0 = verify first). Code: `DealService::mustBeAllowedToSell` (on create as seller and on accept when the person becomes seller), error `seller_verify_needed`, tests `tests/Feature/SellerLimitTest.php`. Not run on Laravel yet.
- [x] 2. Largest deal amount for an unverified seller: setting `unverified_seller_max` (default 3000, must be at most `deal_max`), `DealService::checkSellerAmount` on create as seller, edit and accept-as-seller; error `seller_amount_verify_needed`; test in `SellerLimitTest`. Not run on Laravel yet.
- [x] 3. Per-user restrictions: admin panel > Users (`/admin/users`, `App\Filament\Resources\UserResource`): search by name, username, email, phone; edit: cannot buy, cannot sell, personal largest sale, reason text. Columns `users.buy_blocked`, `sell_blocked`, `sell_max_amount`, `restriction_reason` (migration `2026_12_24_000100`, saved with forceFill, not mass assignable). Checks in `DealService` (`mustBeAllowedToBuy`, `mustBeAllowedToSell`, `checkSellerAmount`). `DealException::flash()` shows a POP-UP (layout `session('popup')`) for these and for the two seller-verify rules; other errors stay a red bar. Tests in `SellerLimitTest`. Written without running Laravel/Filament: the Filament 5 resource may need small fixes.
- [x] 4. Admin panel > Deals (`/admin/deals`, `App\Filament\Resources\DealResource`, read only): search by deal ID, title, buyer or seller username; filter by step; "Open" opens the site deal page where the admin actions are. Test in `SellerLimitTest`. Written without running Filament.
- [x] 5. Admin panel > Users > Edit: three tabs under the form: deals as seller, deals as buyer (each with an Open button to the site deal page), reviews about the person (Hide / Show again sets `ratings.hidden_at`; hidden reviews are already left out of the site and of the star average). `User::dealsAsBuyer/dealsAsSeller/ratingsReceived`. Test in `SellerLimitTest`. Written without running Filament: relation managers may need small fixes. ALL 5 STEPS OF THE SELLER-RULES PLAN ARE DONE.

**Phone verification (Telegram, WhatsApp) is CANCELLED (2026-12-24, owner).** Manual NID verification (KYC) is the only identity check. Remove "phone verification" from every to-do list above; the earlier lines that mention it are history. Next real work: the owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh`, fixes follow from the output; then see the open items (admin queue of things to do, in-app/email notifications, rules/privacy/terms pages, backups, lawyer review).

**Maintenance plan (2026-12-24, owner asked; ONE step at a time):**
- [x] A. Update page: `resources/views/errors/503.blade.php` (Bangla + English, self-contained CSS, refreshes itself every 30 s) replaces the bare "503 Service Unavailable" that `scripts/update.sh` (`artisan down`) shows. Not run on Laravel; check with `php artisan down` then open the site, then `php artisan up`.
- [ ] B. Maintenance switch in the admin panel (planned): a switch with choices of what to stop (new deals, new sign-ups, accepting, payments...), so the admin can pause parts of the site at a weekend while running deals continue; users see a notice banner/pop-up when a part is off. Separate from the full `artisan down` page above.
- Payment numbers: admin adds method, type (personal/agent) and number; buyer picks a method and copies the number. Official icons can be dropped in `public/images/pay/`.
- The browser's confirm popup is replaced by the site's own box (`x-confirm-dialog`, `data-confirm` on a form).
- Deal page: new delivery and rating boxes, star picker with half stars (column `ratings.stars` is now decimal), history newest first.
- [x] B. Maintenance switch: admin panel > Platform settings > "Maintenance switch" (master toggle, 5 part toggles: new deals, accepting, payment details, sign-ups, identity requests; message for users). Code `App\Services\Settings\Maintenance` (admins are never stopped; running deals always continue), checks in `DealService` (create, accept, submitPayment), `KycService::submit`, `GoogleLoginService` (new accounts only), `ManualAuthController::register`. Users see a yellow banner on every page and a pop-up when a paused part is used. Settings `maintenance_*` (ints 0/1 + message). Tests `tests/Feature/MaintenanceTest.php`. Not run on Laravel.

**Notification bell (2026-12-24, owner asked, replaces the yellow maintenance banner):** bell icon in the header (left of the language button, `<x-notice-bell>`), red dot for news this browser has not seen (localStorage), click an item to open the full text. Items: (1) the maintenance notice, built live from the maintenance switch (`NoticeService`), gone when the switch is OFF; (2) messages the admin writes in admin panel > Notifications (`/admin/notices`, `NoticeResource`, table `notices`, migration `2026_12_24_000200`). A paused part still shows the pop-up when someone clicks it. Per-user notifications are NOT built (these are for everyone). Tests `NoticeTest`, `MaintenanceTest`. Not run on Laravel.

**Bell v2 (2026-12-24, owner feedback):** each notice is its own card (maintenance one amber), only one message open at a time and all close when the list closes, narrower on phones (pinned right, 300px), and the list refreshes by itself every 20 s and when the tab comes back (`GET /notices` returns JSON, `notices.list`). Polling was chosen over Reverb for simplicity; a push channel can replace it later. Not run on Laravel.

**500 page and safer update (2026-12-24, owner asked why the 500 showed during an update):** CAUSE: `scripts/update.sh` pulled and built the new code BEFORE `artisan down`, and ran the migration after, so for about a minute the new pages (bell reads the `notices` table) ran on the old database = 500. FIX: `artisan down --render=errors.503` is now the FIRST step (the update page is pre-rendered, no app start), an ERR trap keeps the site on the update page if the update fails and tells the owner what to do. New `resources/views/errors/500.blade.php`: friendly text (Bangla + English) for everybody; ADMINS (logged in) also see the exact reason, file and line, plus a plain hint for a missing table or build (private details are never shown to visitors). New `scripts/last-error.sh` prints the last error of the site log in plain text. Not run on Laravel.

**Settings split (2026-12-24, owner asked):** the one long settings page is now a sidebar group "Settings" with its own page per topic: `/admin/settings/maintenance`, `fee`, `limits`, `time`, `numbers` (payment numbers), `contact`. Classes `App\Filament\Pages\Settings\*Settings` on the base `App\Filament\Support\SettingsPage` (each page saves only its own fields). The old `/admin/platform-settings` address is gone (older notes in this file that mention it mean these pages). `SettingsTest` updated. Not run on Laravel.

**Maintenance page (2026-12-24, owner asked):** the 5 part toggles and the message are in a group that is greyed out and blurred (and not clickable) while "Maintenance is ON" is off; the master toggle is `live()`. `dehydrated()` keeps their values saved while disabled. Not run on Laravel.

**Chat redesign (2026-12-24, owner asked):** `components/deals/chat.blade.php` is smaller and simpler: one-line header (avatar, name, online status, close), deal title as a thin line, the warning is the first small note inside the message list, my messages are solid brand bubbles with the time under them (no name inside), pill input with a round send icon. Launcher is a soft squircle with a chat-dots icon (turns into a down arrow while open). On a phone the box is a small sheet (max 21rem wide, 28rem tall) at the bottom right, NOT full screen. Bug fix: the keyboard no longer opens by itself when the chat opens (the box is focused only when the device has a mouse, `pointer: fine`). If the owner wants a full-screen chat on phones, that is a small change. Checked only with `php -l`/tag balance; look at it on a phone.

**Deal page polish (2026-12-24, owner asked):** history shows the newest 5 events and the older ones open under a "Show N older" box (`<details class="dl-more">`, lang `room.history_more`); the chat box shows the deal title as a bold label with a document icon. Not run on Laravel.

- Profile: only name, mobile and WhatsApp are required (starred); the blue seal needs mobile and WhatsApp; selling also needs a payout number. Address and Telegram are optional. Public profile shows sales, purchases, reviews, and contacts only if the member allows.

**Telegram admin alerts, step 1 (2026-12-25, owner asked):** `App\Services\Telegram\TelegramNotifier` (never throws, token never logged) and `AdminAlerts` (sign-ups; deal events hooked in `DealService::log()`; Bangla texts in `lang/bn/telegram.php`). Setup `bash scripts/setup-telegram.sh` (asks the token hidden, finds the chat id, sends a test; command `safedeal:telegram-test`). Guide and the next steps: `docs/11-telegram-alerts.md` (2: NID and profile-change reviews, 3: buttons and reply through a webhook, 4: error/disk/backup alerts, 5: on/off page). Tests `tests/Feature/TelegramAlertsTest.php`. Not run on Laravel. NEXT for the owner: create the bot with @BotFather, then `bash scripts/setup-telegram.sh`.

**Telegram setup from the admin panel (2026-12-25, owner asked, instead of the command):** admin > Settings > Telegram alerts (`TelegramSettings`, `/admin/settings/telegram`): token field (password type, empty on load, shows "saved" hint), chat id, buttons "Find my chat" (reads getUpdates) and "Send test message". Save checks the token with Telegram `getMe` first, then stores it ENCRYPTED (`settings.telegram_token_enc`, `Crypt`) and the chat id (`telegram_chat_id`). `TelegramNotifier` uses the saved values first, `.env` as fallback. `scripts/setup-telegram.sh` stays as a backup. Tests `TelegramSetupTest`. Not run on Laravel.

**Telegram step 2 (2026-12-25):** alerts for NID request sent/approved/rejected, mobile number request sent/approved/rejected, and safety-relevant profile changes (name, username, payout method/number; masked number; not at the first fill-in). `AdminAlerts::kycSubmitted/kycDecided/phoneAsked/phoneDecided/profileChanged`, texts in `lang/bn/telegram.php`, hooks in `KycService`, `PhoneRequestService`, `ProfileController::update`. Tests `TelegramStep2Test`. NOT done: hold a name/payout-number change until the admin approves (needs an owner decision on which fields). Next: step 3 (buttons and reply from Telegram, webhook).

**2026-12-25:** notification bell: popup for new invitations and deal news, one box per deal with all updates, red dot, "clear all" (column `users.notices_cleared_at`; admin messages stay). Telegram messages use one line per fact. "My deals" page has filter tiles and new cards. README and `docs/06`, `docs/11` rewritten; `setup-server.sh` now installs Node and builds (not yet tried on a fresh server).
Open: automatic daily backup; email for people who are offline.


### Telegram step 3 (2026-12-26): buttons + replies via webhook
Done (untested on server): `TelegramBot`, `TelegramWebhookController`, route `telegram.webhook`, CSRF exemption, "Connect two-way"/"Disconnect" on the Telegram settings page, tests `TelegramStep3Test`.
Where I stopped: owner must run `git pull && bash scripts/test.sh && bash scripts/update.sh`, then press "Connect two-way". Next: step 4 (more alerts: error 500, disk full, backup failed, big deals, daily summary, low ratings, suspicious activity), step 5 (admin page to switch each alert on/off).

### Telegram step 4 (2026-12-26): system and safety alerts
Done (untested on server): 500 error alert, disk check (hourly), daily summary (21:00 Dhaka), low-rating alert, suspicious TrxID/NID alerts, big-payment marker, `safedeal:telegram-notify`, tests `TelegramStep4Test`. New env: `SAFEDEAL_ALERT_BIG_AMOUNT`, `SAFEDEAL_ALERT_DISK_PERCENT` (in `.env.example`; defaults work without setting).
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` and reports. Next: step 5 (admin page to switch each alert type on/off); write a backup script that calls `safedeal:telegram-notify` on failure.

### Telegram step 5 (2026-12-26): alert switches
Done (untested on server): admin page "Telegram alerts" (`TelegramAlertSettings`), 11 switches `tg_alert_*`, gates in `AdminAlerts`, tests `TelegramStep5Test` (+ `alerts` added to `SettingsTest`). Telegram plan steps 1-5 are now all written.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` and reports (steps 3, 4, 5 are all untested). Then: press "Connect two-way" on `/admin/settings/telegram`. Open ideas: write a backup script that calls `safedeal:telegram-notify` on failure; decide whether name/payout-number changes should be held for admin approval.

Owner decision (2026-12-26): the backup script and "hold name/payout-number changes for admin approval" are NOT needed for now. Do not build them unless the owner asks again.

### Home page explainer video (2026-12-26, owner asked)
Added a 77s Bangla explainer video at the top of the "How it works" section: `public/videos/safe-deal-intro.mp4` (+ poster `.webp`), loads only on play, hidden if the file is missing. It was made with Remotion outside this repo (the owner has the project ZIP). The app screens in it are simplified drawings, so re-check the video when sign-up, profile or payment screens change.

Where I stopped: owner runs `bash scripts/update.sh`, opens the home page and plays the video on phone and computer.

### Home page video now plays from YouTube (2026-12-26, owner asked)
Replaces the self-hosted MP4 above (file removed, poster kept). The video id is `home_video_youtube_id` in `config/safedeal.php`. The player (youtube-nocookie) loads only after play.

Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh`, opens the home page and presses play.

Video follow-up (2026-12-26): red play button; the player sends `unloadModule captions` while starting so subtitles stay off (unofficial YouTube behaviour, not testable in the sandbox: owner to confirm on the live site).

### Help bot (2026-12-26)
Owner asked for a round "AI" help button with a small chat and quick-question chips (reference screenshots from another site; name and look are our own: "Safe Deal সহায়িকা"). Built as a FAQ bot, NO AI and no API key (owner chose "ready answers"): `components/help-bot.blade.php`, `lang/{bn,en}/help.php` (questions, answers, keywords), CSS block at the end of `ui.css`, tests `HelpBotTest`. Times, fee and fix count in answers come from the admin settings. Hidden on the deal page (deal chat uses the corner). Contact links fall back from the home-page contact settings.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh`, looks at the button/panel on phone (390px), dark mode, English. Next, only if the owner asks: edit answers from the admin panel; real AI (Claude API) as a second step after the FAQ.

### Live chat in the help bot (2026-12-26)
Owner asked: when the bot has no answer, a live-agent option; the message goes to the admin's Telegram bot and the admin's Telegram reply reaches the visitor instantly. Replaces the Telegram/WhatsApp contact links that the bot showed. Built: migration `2026_12_26_000100` (new tables), `SupportChatService`, `SupportChatController` (`support.send`, `support.poll`), `AdminAlerts::supportMessage`, reply handling in `TelegramBot`, new alert switch `tg_alert_support`, UI in `help-bot.blade.php`, tests `SupportChatTest`. Details in `docs/11-telegram-alerts.md`.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` (a migration runs), then tests with a phone/private window: write to the live agent, reply on Telegram. Open: admin list of chats, clean-up of old chats (needs the owner's wish).

### News bar at the top (2026-12-26)
Owner asked for a sliding news bar above the header (idea seen on another site), with admin on/off per kind of line, own lines, and the text in the visitor's language. Built: `TickerService`, `components/news-ticker.blade.php` (placed above the header in the layout), CSS at the end of `ui.css` (paused on hover, no sliding with reduced motion), migration `2026_12_26_000200` (`ticker_items`), admin page "News bar" (`/admin/settings/ticker`: master switch OFF at first, total deals, today's deals, maintenance message, own lines) and "News bar lines" (Bangla + English text, end date, order, active), tests `TickerTest`. Numbers are real; a count of 0 is left out.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` (migration), then turns the bar ON in the admin and looks at it on a phone, dark mode and English.

### Review of Safe Deal itself (2026-12-27)
Owner: after a deal is done people only rate each other; the website/admin should be rated too. Built: table `service_reviews` (migration `2026_12_27_000100`, one per person per deal), `DealService::rateService`, form on the finished deal page (`deals/_ratings.blade.php`, action `rate-service`, the writer sees only their own review), admin list "Reviews of Safe Deal" (`ServiceReviewResource`, hide/show, filter low ratings), Telegram alert for 1-2 stars (same "low ratings" switch), tests `ServiceReviewTest`.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` (migration). Not built (ask the owner first): showing the average of these reviews publicly on the home page.
Note: another assistant works in the same repo (Claude Sonnet 5.6 sessions); always `git pull --rebase` first. The 5-minute live-chat idle and the news-bar changes of 2026-12-26 came from there.

### Coupons (2026-12-27)
Owner-approved design: a coupon takes something off the FEE of one deal, never off the price; fee 0 means no discount. Two kinds (percent of the fee, or fixed taka off the fee); each coupon has a table "from deal amount X: discount Y" the admin writes; limits: all uses, uses per person, end date, on/off. A separate coupon box on the create-deal page and on the deal page until the money is sent (buyer or seller, whoever knows the code; "per person" counts whoever typed it). The discount is written on the deal (`fee_gross`, `fee_discount`, `fee_amount`, `coupon_id`, `coupon_code`) so it is locked like other terms; with seller-pays or split the shares follow from `fee_amount`. If the deal is cancelled before payment (invite cancelled/declined/expired, payment time missed) the use is given back. Built: migration `2026_12_27_000200`, `CouponService`, `DealService::applyCoupon` + hooks, admin "Coupons" (`CouponResource`, tiers repeater), tests `CouponTest`.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh` (migration). Fee is 0% now, so test coupons only after setting a fee in Settings > Fee. Open: the calculator on the create page does not preview the coupon; the home page does not mention coupons.

### Coupon audience (2026-12-27)
Owner asked for coupons that are only for new users or that the admin gives by hand. A coupon now has "who can use it": everybody / new users only (the person typing the code has no finished deal yet) / only the users the admin picks (search by name or email in the coupon form). Migration `2026_12_27_000300` (`coupons.audience`, table `coupon_user`); check in `CouponService::mayUse`; error `coupon_audience`; test added in `CouponTest`.
Where I stopped: owner runs `git pull && bash scripts/test.sh && bash scripts/update.sh`. Not built: sending the code to the picked user by notification (the admin tells them the code himself).

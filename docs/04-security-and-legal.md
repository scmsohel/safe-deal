# Security and legal

## Read this before any real money moves

This project holds other people's money between a buyer and a seller. Under Bangladesh's Payment and Settlement Systems Act 2024, operating payment services or **holding funds for the public without Bangladesh Bank's authorisation is not allowed**. Bangladesh Bank published a public warning in September 2026 naming 22 unlicensed online payment platforms.

Sources, checked December 2026:

- https://www.dhakatribune.com/business/420801/bb-warns-against-22-unauthorized-online-payment
- https://vdb-loi.com/?p=4970

Payments are also sent to a **personal** mobile-wallet number in phase 1. Wallet providers can restrict or freeze accounts with heavy or business-like traffic, and a frozen account would trap other people's money.

This is not legal advice. **Before real customers' money is used:**

1. Talk to a Bangladeshi lawyer about the licence question and about using a personal number.
2. Ask a licensed payment company whether a merchant or escrow style arrangement is possible, so Safe Deal never holds the money itself.
3. Write the owner's decision in `docs/decisions.md` and tick the gate in `docs/08-roadmap-progress.md`.

Until then, run only with test or sample money. Every prototype and demo page says "no real money".

## Prohibited items

Shown in the sign-up tick, on the Rules page and in the FAQ:

- Stolen or hacked accounts, data or cards
- Pirated software and courses
- Gambling or betting
- Drugs, weapons, adult content
- Fake IDs, certificates or documents
- Dollar and crypto trading

The admin can cancel and refund any deal. Every deal has a Report button. The owner cannot claim the site does not look at what is traded, because the money goes to the owner's number. These measures show good faith and are not a full protection.

## Data protection

- NID photos and a selfie are collected only for the manual identity check (KYC, `docs/decisions.md` 2026-12-23): encrypted, admin-only, deleted after `SAFEDEAL_KYC_KEEP_DAYS`. The NID number is stored encrypted plus a keyed hash (duplicate check); the lawyer must confirm this. Otherwise collect only: Google name, email, avatar, phone, payout number, optional district and Facebook link.
- Phone and payout numbers are visible only to the admin.
- Delete or anonymise a user's personal data on request, but keep deal and payment records needed for disputes and accounting.
- A privacy policy page is required before launch. It must say what is stored and why.
- Backups are encrypted or kept on a disk only the owner controls. Test a restore.

## Application security checklist

- [ ] HTTPS everywhere, secure cookies
- [ ] Policies so a user sees only their own deals
- [ ] Validate and escape all input, Blade escapes by default, never print user text unescaped
- [ ] Rate limit login, TrxID submission, chat, reports
- [ ] Unique database index on `payments.trx_id`
- [ ] Money changes only inside transactions, in service classes, covered by tests
- [ ] File uploads: type and size checks, outside the web root, authorised download route
- [ ] Admin: two-step verification, separate strong password, every action in the activity log
- [ ] `.env` never in git, `APP_DEBUG=false` in production
- [ ] Dependency updates checked regularly
- [ ] Automatic backups of database and uploads, restore tested
- [ ] A real admin role that cannot be obtained by editing a form field

## Fraud notes

A free verification (Google plus a Telegram-shared phone number) proves access to an account, not identity. To limit scam accounts: low limit for new accounts, limit grows with completed deals and good ratings, one account per phone number, block on confirmed fraud, and consider NID later when volume is high.

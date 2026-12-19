# Product specification

Everything here was decided with the owner. Items marked **OPEN** are not decided yet.

## Users and accounts

- One account can both buy and sell. For each deal the account is either the buyer or the seller.
- Sign-up is with **Google**. After that the user must complete a profile.
- Profile fields:

| Field | Required | Who can see it |
|---|---|---|
| Full name | yes | everyone |
| Username (unique) | yes | everyone |
| Mobile number | yes, must be verified | admin only |
| Payout method (bKash, Nagad, Rocket, Bank) and number | yes, before dealing | admin only |
| District | no | everyone |
| Facebook profile link | no | the other side of a deal |
| Tick: "I will not trade anything illegal and accept the rules" | yes | |

- **Verification:** the mobile number is verified through a Telegram bot ("Share contact"). WhatsApp is a fallback for people without Telegram. **No NID.** One phone number per account. Changing the number or payout details needs verification again.
- Until profile and verification are complete, a user can browse but cannot create or accept a deal or pay.
- Public profile shows: name, photo, rating, number of completed deals, member since.
- New accounts have a lower deal limit (default ৳2,000). After the first completed deal the normal limit applies (default ৳10,000). Both are admin settings.
- Admin can block and unblock a user. A blocked user cannot start or continue deals.
- **OPEN:** account recovery when someone loses their Google account or phone number.

## Deals

- **Either side can start a deal** (buyer or seller). The other side must open the link, log in, read the terms and press Accept.
- A deal requires: product name, category, product details, terms, price. Details and terms are mandatory, so a deal cannot be created without them.
- Categories: design file, software/website, service, phone/gadget, other.
- All kinds of products are allowed except the prohibited list (see `docs/04-security-and-legal.md`).
- Once the other side accepts, **terms cannot be changed**.
- Price limits: min ৳50, max set by admin.
- **Fee:** percentage plus a minimum, both set by admin. **The owner wants 0 at launch.** The fee is deducted from the seller's payout. On refund the buyer gets the full amount back.
- Fee, limits and deadlines are copied onto the deal when it is created. Changing settings later affects only new deals. The admin can extend the time of one running deal, with a written reason that goes to the deal log.

## Money flow (phase 1, manual)

1. Buyer sees the admin's payment number on the deal page, sends money there, then submits: method, the number they sent from, and the **TrxID**.
2. Admin checks their own account (amount, number, TrxID) and presses "Money received" or "Not received".
3. A TrxID can be used only once in the whole system.
4. Seller delivers: link, code or description. Delivery is kept in the log.
5. Buyer checks and presses "All good, release", or asks for a fix, or calls the admin.
6. Admin sends the seller `price - fee` to the seller's payout number, then records the payout TrxID. The deal is complete.
7. Refund: admin sends the buyer the full price to the number the buyer paid from and records the refund TrxID.

The site always shows: "Never pay outside this site."

**OPEN:** who pays the send-money or cash-out charge of the payment provider (the owner, the seller, or added to the fee).

Phase 2 (after the site works): a payment gateway as a separate module. The deal flow stays the same.

## Revisions and disputes

- If the delivery is wrong the buyer writes what is wrong and asks for a fix. Up to **2 fix requests** per deal. The seller delivers again.
- After that, or at any time, the buyer can call the admin. The seller can also call the admin once a fix is requested.
- Admin sees the chat, every delivery, the terms and the log, then decides one of: seller gets paid, buyer is refunded, or seller must deliver again.
- Admin can cancel any deal. Before payment it is just cancelled. After payment it becomes a refund.
- A **Report** button on every deal sends it to the admin.

## Deadlines (admin can edit; apply to new deals)

| What | Default | If it passes |
|---|---|---|
| Buyer pays | 12 h | Deal is cancelled |
| Admin verifies payment | 2 h in daytime | Admin is notified again |
| Seller delivers | 24 h | Buyer can ask for a refund |
| Buyer checks | 24 h | Admin can release the money to the seller |

A countdown is shown on the deal page. Deadlines are enforced by the Laravel scheduler.

**OPEN:** how long an invitation stays open before it expires.

## Deal room

- Header: current state, a progress bar (Accept, Payment, Hold, Delivery, Check, Done), a big line "Your turn" or "Waiting for: name", and the countdown.
- Deal details, chat (text, screenshots), delivery box, full log with times.
- A fixed notice at the top of the chat: do not pay or talk about payment outside the site.

## Ratings and reviews

- After a deal is **complete** both sides can rate each other, 1 to 5 stars, comment optional. One rating per side per deal.
- Refunded or cancelled deals cannot be rated.
- Admin can hide a comment that has abuse or phone numbers. Admin must not remove a review only because it is bad.

## Home page (public)

- Hero, trust points, "the problem" comparison, how it works (clickable steps), where the money sits, what can be traded, safety features, fee calculator, recent deals, reviews, FAQ, contact, call to action, footer.
- Counters: visitors, registered users, verified users, completed deals. **Real numbers from the database.**
- Recent deals and reviews come only from real **completed** deals. Names are half hidden (Ra\*\*\*). Deal titles are not shown, only the category and amount.
- Empty state, before any deal exists: "Be the first. Completed deals appear here." No invented numbers or reviews.
- Contact section links to Telegram, WhatsApp, Facebook. The owner must supply the real links.

## Admin panel

Dashboard (money held, deals today, fee income, work waiting, charts), deals table with search and filters, payment verification, payouts and refunds, disputes, users (block/unblock, ratings), review moderation, settings (fee, limits, deadlines, payment number), activity log. Admin login needs two-step verification. The prototype is in `design/prototypes/`.

## Languages

Bangla (default) and English, switch button in the header. Digits stay English. Text typed by users is never translated.

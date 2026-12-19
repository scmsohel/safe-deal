# Deal state machine

This is the most important file for correctness. Every row needs a Pest test. All transitions run inside a database transaction and write a `deal_events` row.

## States

| State | Meaning | Whose turn |
|---|---|---|
| `invite` | Created, waiting for the other side to accept | other side |
| `pay` | Accepted, buyer must pay | buyer |
| `verify` | Buyer submitted TrxID, admin must check | admin |
| `deliver` | Money is held, seller must deliver | seller |
| `check` | Delivered, buyer must check | buyer |
| `redo` | Buyer asked for a fix, seller must deliver again | seller |
| `dispute` | Admin called, admin must decide | admin |
| `payout` | Seller is to be paid | admin |
| `refund` | Buyer is to be refunded | admin |
| `done` | Seller paid | none |
| `refunded` | Buyer refunded | none |
| `cancelled` | Closed before any money was held | none |

## Transitions

| From | Action | Who | To | Rules |
|---|---|---|---|---|
| (none) | create | buyer or seller | `invite` | details and terms required, amount within the user's limit, both users verified and not blocked |
| `invite` | accept | the other side | `pay` | terms locked from now on; set `due_at` = now + pay hours |
| `invite` | decline | the other side | `cancelled` | |
| `pay` | submit payment | buyer | `verify` | TrxID unique in the whole system, method and number valid; `due_at` = now + verify hours |
| `pay` | deadline passes | system | `cancelled` | |
| `verify` | money received | admin | `deliver` | `due_at` = now + deliver hours |
| `verify` | not received | admin | `pay` | TrxID cleared so the buyer can submit again |
| `verify` | deadline passes | system | `verify` | notify the admin again, do not change state |
| `deliver` | deliver | seller | `check` | body required; `due_at` = now + check hours |
| `deliver` | cannot deliver | seller | `refund` | |
| `deliver` | refund request after deadline | buyer | `refund` | only after `due_at` has passed |
| `check` | confirm | buyer | `payout` | |
| `check` | ask for fix | buyer | `redo` | reason required; `revisions_used` < 2; increment; `due_at` = now + deliver hours |
| `check` | call admin | buyer | `dispute` | reason required |
| `check` | deadline passes | system | `check` | admin may now release; the button appears for the admin |
| `check` (after deadline) | release | admin | `payout` | |
| `redo` | deliver again | seller | `check` | |
| `redo` | cannot fix | seller | `refund` | |
| `redo` | call admin | buyer or seller | `dispute` | |
| `dispute` | decide: seller gets paid | admin | `payout` | |
| `dispute` | decide: refund | admin | `refund` | |
| `dispute` | decide: deliver again | admin | `redo` | |
| `payout` | record payout | admin | `done` | payout TrxID required; amount = `amount - fee_amount`; to the seller's payout number |
| `refund` | record refund | admin | `refunded` | refund TrxID required; amount = full price; to the number the buyer paid from |
| `invite`, `pay` | admin cancels | admin | `cancelled` | |
| `verify`, `deliver`, `check`, `redo`, `dispute` | admin cancels | admin | `refund` | |
| `done` | rate | buyer and seller, once each | `done` | 1 to 5 stars, comment optional |

## Invariants

- Money is "held" in the states `deliver`, `redo`, `check`, `dispute`, `payout`, `refund`. The admin dashboard "money held" figure sums exactly these.
- `amount`, `terms`, `description`, buyer and seller never change after `accept`.
- A TrxID appears once in `payments.trx_id` and once per payout or refund in `payouts.trx_id`.
- `fee_amount` is fixed at creation. Seller payout = `amount - fee_amount`. Refund = `amount`.
- Only the user whose turn it is, or the admin, can act. Everyone else gets a 403.
- Blocked users cannot act.

## Prototype

The clickable prototype `design/prototypes/website-demo.html` implements these rules in JavaScript. It is the best reference for the exact wording and button order. The prototype stores data in the browser only. It is not production code.

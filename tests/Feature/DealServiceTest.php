<?php

use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\Deal;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\User;
use App\Services\Deals\DealService;
use App\Services\Settings\SettingsService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ---------------------------------------------------------------- helpers

function svc(): DealService
{
    return app(DealService::class);
}

function person(array $over = []): User
{
    static $n = 0;
    $n++;

    return User::factory()->create(array_merge([
        'username' => "user{$n}",
        'profile_completed_at' => now(),
        'district' => 'Dhaka', 'address' => 'Road 1, Mirpur', 'whatsapp' => '01700000000', 'phone' => '015'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
        'payout_method' => 'bkash',
        'payout_number' => '017'.str_pad((string) $n, 8, '0', STR_PAD_LEFT),
    ], $over));
}

function admin(): User
{
    return person(['is_admin' => true]);
}

/** The reason code of the DealException a closure throws, or null if it did not throw one. */
function reasonOf(callable $fn): ?string
{
    try {
        $fn();
    } catch (DealException $e) {
        return $e->reason;
    }

    return null;
}

function terms(array $over = []): array
{
    return array_merge([
        'title' => 'Logo design',
        'category' => 'design',
        'description' => 'One logo, two colours.',
        'terms' => 'Send the PNG and the source file.',
        'amount' => 1500,
    ], $over);
}

function trx(): string
{
    static $n = 0;

    return 'TRX'.str_pad((string) ++$n, 8, '0', STR_PAD_LEFT);
}

/** Walks a deal through the real service up to the wanted state. Returns [deal, buyer, seller, admin]. */
function dealIn(DealState $state, array $termsOver = []): array
{
    $buyer = person();
    $seller = person();
    $admin = admin();
    $s = svc();

    $deal = $s->create($buyer, 'buyer', terms($termsOver));
    if ($state === DealState::Invite) {
        return [$deal, $buyer, $seller, $admin];
    }
    $deal = $s->accept($deal, $seller);
    if ($state === DealState::Pay) {
        return [$deal, $buyer, $seller, $admin];
    }
    $deal = $s->submitPayment($deal, $buyer, 'bkash', '01799999999', trx());
    if ($state === DealState::Verify) {
        return [$deal, $buyer, $seller, $admin];
    }
    $deal = $s->confirmPayment($deal, $admin);
    if ($state === DealState::Deliver) {
        return [$deal, $buyer, $seller, $admin];
    }
    $deal = $s->deliver($deal, $seller, 'Here is the file: link');
    if ($state === DealState::Check) {
        return [$deal, $buyer, $seller, $admin];
    }
    if ($state === DealState::Redo) {
        return [$s->requestFix($deal, $buyer, 'Colours are wrong'), $buyer, $seller, $admin];
    }
    if ($state === DealState::Dispute) {
        return [$s->callAdmin($deal, $buyer, 'Not what we agreed'), $buyer, $seller, $admin];
    }
    $deal = $s->confirmReceived($deal, $buyer);
    if ($state === DealState::Payout) {
        return [$deal, $buyer, $seller, $admin];
    }
    if ($state === DealState::Done) {
        return [$s->recordPayout($deal, $admin, trx()), $buyer, $seller, $admin];
    }
    throw new InvalidArgumentException("dealIn() cannot build $state->value");
}

// ---------------------------------------------------------------- creating a deal

it('opens an invitation with a code, the creator role, a snapshot and an expiry', function () {
    $this->travelTo(now()->startOfSecond());
    $buyer = person();
    $deal = svc()->create($buyer, 'buyer', terms());

    expect($deal->state)->toBe(DealState::Invite)
        ->and($deal->code)->toHaveLength(10)
        ->and($deal->creator_id)->toBe($buyer->id)
        ->and($deal->buyer_id)->toBe($buyer->id)
        ->and($deal->seller_id)->toBeNull()
        ->and($deal->amount)->toBe(1500)
        ->and($deal->pay_hours)->toBe(12)
        ->and($deal->max_revisions)->toBe(2)
        ->and($deal->invite_expires_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and($deal->events()->pluck('event')->all())->toBe(['created']);

    $seller = person();
    $other = svc()->create($seller, 'seller', terms());
    expect($other->seller_id)->toBe($seller->id)->and($other->buyer_id)->toBeNull();
});

it('copies fee and deadlines onto the deal so later settings changes do not touch it', function () {
    (new SettingsService)->update(['fee_percent' => 2.0, 'pay_hours' => 6]);
    $deal = svc()->create(person(), 'buyer', terms());

    (new SettingsService)->update(['fee_percent' => 10.0, 'pay_hours' => 48]);

    $deal->refresh();
    expect($deal->fee_amount)->toBe(30)->and($deal->pay_hours)->toBe(6);
});

it('refuses a new deal when a rule is broken', function (array $userOver, array $termsOver, string $role, string $reason) {
    $user = person($userOver);
    expect(reasonOf(fn () => svc()->create($user, $role, terms($termsOver))))->toBe($reason);
    expect(Deal::count())->toBe(0);
})->with([
    'blocked user' => [['blocked_at' => now()], [], 'buyer', 'blocked'],
    'profile not finished' => [['profile_completed_at' => null], [], 'buyer', 'profile_incomplete'],
    'below the minimum' => [[], ['amount' => 49], 'buyer', 'amount_too_low'],
    'above the new account limit' => [[], ['amount' => 2001], 'seller', 'amount_too_high'],
    'amount with decimals' => [[], ['amount' => '100.5'], 'buyer', 'bad_amount'],
    'no title' => [[], ['title' => '  '], 'buyer', 'title_required'],
    'no description' => [[], ['description' => ''], 'buyer', 'description_required'],
    'no terms' => [[], ['terms' => ''], 'buyer', 'terms_required'],
    'unknown category' => [[], ['category' => 'weapons'], 'buyer', 'bad_category'],
    'unknown role' => [[], [], 'admin', 'bad_role'],
]);

it('accepts the minimum and the new account limit exactly', function () {
    expect(svc()->create(person(), 'buyer', terms(['amount' => 50]))->amount)->toBe(50)
        ->and(svc()->create(person(), 'buyer', terms(['amount' => 2000]))->amount)->toBe(2000);
});

it('lifts the new account limit after enough completed deals', function () {
    $user = person();
    expect(svc()->maxAmountFor($user))->toBe(2000);

    foreach (range(1, 3) as $i) {
        Deal::create(terms() + [
            'code' => "done{$i}", 'creator_id' => $user->id, 'buyer_id' => $user->id, 'seller_id' => person()->id,
            'pay_hours' => 12, 'verify_hours' => 2, 'deliver_hours' => 24, 'check_hours' => 24, 'max_revisions' => 2,
            'state' => 'done', 'state_changed_at' => now(),
        ]);
    }

    expect(svc()->maxAmountFor($user))->toBe(10000)
        ->and(svc()->create($user, 'buyer', terms(['amount' => 10000]))->amount)->toBe(10000)
        ->and(reasonOf(fn () => svc()->create($user, 'buyer', terms(['amount' => 10001]))))->toBe('amount_too_high');
});

it('needs a verified phone only when the switch is on', function () {
    config(['safedeal.require_phone_verified' => true]);
    expect(reasonOf(fn () => svc()->create(person(), 'buyer', terms())))->toBe('phone_not_verified');

    config(['safedeal.require_phone_verified' => false]);
    expect(svc()->create(person(), 'buyer', terms()))->toBeInstanceOf(Deal::class);
});

// ---------------------------------------------------------------- invitation

it('lets only the creator edit the terms, and only before acceptance', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Invite);

    expect(reasonOf(fn () => svc()->editTerms($deal, $seller, terms())))->toBe('not_creator');

    $edited = svc()->editTerms($deal, $buyer, terms(['amount' => 1000, 'title' => 'New title']));
    expect($edited->amount)->toBe(1000)->and($edited->title)->toBe('New title');

    svc()->accept($edited, $seller);
    expect(reasonOf(fn () => svc()->editTerms($deal, $buyer, terms())))->toBe('wrong_state');
});

it('lets the other side accept: roles are set, terms lock and the pay timer starts', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, $buyer, $seller] = dealIn(DealState::Pay);

    expect($deal->state)->toBe(DealState::Pay)
        ->and($deal->buyer_id)->toBe($buyer->id)
        ->and($deal->seller_id)->toBe($seller->id)
        ->and($deal->accepted_at)->not->toBeNull()
        ->and($deal->due_at->equalTo(now()->addHours(12)))->toBeTrue();
});

it('does not let the creator accept their own invitation', function () {
    [$deal, $buyer] = dealIn(DealState::Invite);
    expect(reasonOf(fn () => svc()->accept($deal, $buyer)))->toBe('own_invite');
});

it('refuses acceptance by a blocked user, an unfinished profile or someone over their limit', function () {
    $big = person();
    foreach (range(1, 3) as $i) {
        Deal::create(terms() + [
            'code' => "big{$i}", 'creator_id' => $big->id, 'buyer_id' => $big->id, 'seller_id' => person()->id,
            'pay_hours' => 12, 'verify_hours' => 2, 'deliver_hours' => 24, 'check_hours' => 24, 'max_revisions' => 2,
            'state' => 'done', 'state_changed_at' => now(),
        ]);
    }
    $deal = svc()->create($big, 'buyer', terms(['amount' => 5000]));

    expect(reasonOf(fn () => svc()->accept($deal, person())))->toBe('amount_too_high')
        ->and(reasonOf(fn () => svc()->accept($deal, person(['blocked_at' => now()]))))->toBe('blocked')
        ->and(reasonOf(fn () => svc()->accept($deal, person(['profile_completed_at' => null]))))->toBe('profile_incomplete');
});

it('refuses acceptance after the invitation expired', function () {
    [$deal, , $seller] = dealIn(DealState::Invite);
    $this->travel(8)->days();

    expect(reasonOf(fn () => svc()->accept($deal, $seller)))->toBe('invite_expired');
});

it('lets the other side decline and the creator cancel an invitation', function () {
    [$a, $buyer, $seller] = dealIn(DealState::Invite);
    expect(svc()->decline($a, $seller)->state)->toBe(DealState::Cancelled);

    [$b, $buyer2, $seller2] = dealIn(DealState::Invite);
    expect(reasonOf(fn () => svc()->cancelInvite($b, $seller2)))->toBe('not_creator')
        ->and(svc()->cancelInvite($b, $buyer2)->state)->toBe(DealState::Cancelled);
});

// ---------------------------------------------------------------- payment

it('takes the payment details from the buyer and moves to verify with the admin timer', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, $buyer] = dealIn(DealState::Verify);

    $payment = $deal->payments()->first();
    expect($deal->state)->toBe(DealState::Verify)
        ->and($deal->due_at->equalTo(now()->addHours(2)))->toBeTrue()
        ->and($payment->status)->toBe('submitted')
        ->and($payment->from_number)->toBe('01799999999')
        ->and($payment->trx_id)->toStartWith('TRX');
});

it('lets only the buyer submit a payment, and only while waiting for payment', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Pay);

    expect(reasonOf(fn () => svc()->submitPayment($deal, $seller, 'bkash', '01711111111', trx())))->toBe('not_buyer')
        ->and(reasonOf(fn () => svc()->submitPayment($deal, person(), 'bkash', '01711111111', trx())))->toBe('not_buyer');

    $verify = svc()->submitPayment($deal, $buyer, 'bkash', '01711111111', trx());
    expect(reasonOf(fn () => svc()->submitPayment($verify, $buyer, 'bkash', '01711111111', trx())))->toBe('wrong_state');
});

it('rejects bad payment input', function (string $method, string $number, string $trx, string $reason) {
    [$deal, $buyer] = dealIn(DealState::Pay);
    expect(reasonOf(fn () => svc()->submitPayment($deal, $buyer, $method, $number, $trx)))->toBe($reason);
    expect(Payment::count())->toBe(0);
})->with([
    'unknown method' => ['paypal', '01711111111', 'ABCDEF12', 'bad_method'],
    'short number' => ['bkash', '0171111', 'ABCDEF12', 'bad_number'],
    'not a mobile number' => ['nagad', '02711111111', 'ABCDEF12', 'bad_number'],
    'short trx' => ['bkash', '01711111111', 'AB1', 'bad_trx'],
    'trx with symbols' => ['bkash', '01711111111', 'AB-CDE_12!', 'bad_trx'],
]);

it('cleans spaces, dashes and case in the payment input', function () {
    [$deal, $buyer] = dealIn(DealState::Pay);
    $d = svc()->submitPayment($deal, $buyer, ' BKash ', '01711-111 111', ' abc123xyz ');

    $p = $d->payments()->first();
    expect($p->method)->toBe('bkash')->and($p->from_number)->toBe('01711111111')->and($p->trx_id)->toBe('ABC123XYZ');
});

it('lets a TrxID be used on one deal only', function () {
    [$a, $buyerA] = dealIn(DealState::Pay);
    [$b, $buyerB] = dealIn(DealState::Pay);

    svc()->submitPayment($a, $buyerA, 'bkash', '01711111111', 'SAMETRX123');

    expect(reasonOf(fn () => svc()->submitPayment($b, $buyerB, 'bkash', '01722222222', 'sametrx123')))->toBe('trx_used')
        ->and($b->fresh()->state)->toBe(DealState::Pay);
});

it('enforces the unique TrxID in the database itself, not only in code', function () {
    [$deal] = dealIn(DealState::Verify);
    $trx = $deal->payments()->first()->trx_id;

    expect(fn () => Payment::create([
        'deal_id' => $deal->id, 'method' => 'bkash', 'from_number' => '01711111111', 'trx_id' => $trx, 'status' => 'submitted',
    ]))->toThrow(QueryException::class);
});

it('lets the buyer pay only before the payment deadline', function () {
    [$deal, $buyer] = dealIn(DealState::Pay);
    $this->travel(13)->hours();

    expect(reasonOf(fn () => svc()->submitPayment($deal, $buyer, 'bkash', '01711111111', trx())))->toBe('deadline_passed');
});

it('lets only an admin confirm the payment, then the seller timer starts', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Verify);

    expect(reasonOf(fn () => svc()->confirmPayment($deal, $buyer)))->toBe('not_admin')
        ->and(reasonOf(fn () => svc()->confirmPayment($deal, $seller)))->toBe('not_admin');

    $d = svc()->confirmPayment($deal, $admin);
    expect($d->state)->toBe(DealState::Deliver)
        ->and($d->due_at->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($d->payments()->first()->status)->toBe('verified')
        ->and($d->payments()->first()->verified_by)->toBe($admin->id);
});

it('frees the TrxID when the admin rejects the payment so the buyer can try again', function () {
    [$deal, $buyer, , $admin] = dealIn(DealState::Verify);
    $trx = $deal->payments()->first()->trx_id;

    expect(reasonOf(fn () => svc()->rejectPayment($deal, $admin, '')))->toBe('note_required')
        ->and(reasonOf(fn () => svc()->rejectPayment($deal, $buyer, 'no')))->toBe('not_admin');

    $d = svc()->rejectPayment($deal, $admin, 'Money did not arrive');
    $p = $d->payments()->first();
    expect($d->state)->toBe(DealState::Pay)
        ->and($p->status)->toBe('rejected')
        ->and($p->trx_id)->toBeNull()
        ->and($p->rejected_trx_id)->toBe($trx);

    $again = svc()->submitPayment($d, $buyer, 'bkash', '01711111111', $trx);
    expect($again->state)->toBe(DealState::Verify)->and($again->payments()->count())->toBe(2);
});

// ---------------------------------------------------------------- delivery and checking

it('lets only the seller deliver, with a message, and the buyer timer starts', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, $buyer, $seller] = dealIn(DealState::Deliver);

    expect(reasonOf(fn () => svc()->deliver($deal, $buyer, 'x')))->toBe('not_seller')
        ->and(reasonOf(fn () => svc()->deliver($deal, $seller, '  ')))->toBe('delivery_required');

    $d = svc()->deliver($deal, $seller, 'Here you go');
    expect($d->state)->toBe(DealState::Check)
        ->and($d->due_at->equalTo(now()->addHours(24)))->toBeTrue()
        ->and($d->deliveries()->count())->toBe(1);
});

it('cannot deliver before the payment is confirmed', function () {
    [$deal, , $seller] = dealIn(DealState::Verify);
    expect(reasonOf(fn () => svc()->deliver($deal, $seller, 'early')))->toBe('wrong_state');
});

it('limits fix requests to the number copied onto the deal', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Check);

    expect(reasonOf(fn () => svc()->requestFix($deal, $buyer, '')))->toBe('reason_required')
        ->and(reasonOf(fn () => svc()->requestFix($deal, $seller, 'x')))->toBe('not_buyer');

    foreach ([1, 2] as $round) {
        $deal = svc()->requestFix($deal, $buyer, "Round {$round}");
        expect($deal->state)->toBe(DealState::Redo)->and($deal->revisions_used)->toBe($round);
        $deal = svc()->deliver($deal, $seller, "Fixed {$round}");
    }

    expect(reasonOf(fn () => svc()->requestFix($deal, $buyer, 'once more')))->toBe('no_fixes_left');
});

it('lets the buyer confirm receipt, then the admin records the seller payout minus the fee', function () {
    (new SettingsService)->update(['fee_percent' => 2.0]);
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Payout);

    expect($deal->fee_amount)->toBe(30)
        ->and(reasonOf(fn () => svc()->recordPayout($deal, $buyer, trx())))->toBe('not_admin');

    $done = svc()->recordPayout($deal, $admin, 'payout0001');
    $payout = $done->payouts()->first();

    expect($done->state)->toBe(DealState::Done)
        ->and($done->completed_at)->not->toBeNull()
        ->and($done->due_at)->toBeNull()
        ->and($payout->type)->toBe('seller_payout')
        ->and($payout->amount)->toBe(1470)
        ->and($payout->to_number)->toBe($seller->payout_number)
        ->and($payout->method)->toBe('bkash')
        ->and($payout->paid_by)->toBe($admin->id);
});

it('pays the whole amount when the fee is zero (launch setting)', function () {
    [$deal, , , $admin] = dealIn(DealState::Payout);
    expect(svc()->recordPayout($deal, $admin, trx())->payouts()->first()->amount)->toBe(1500);
});

it('records a payout only once and never with a used TrxID', function () {
    [$deal, , , $admin] = dealIn(DealState::Payout);
    $usedTrx = $deal->payments()->first()->trx_id;

    expect(reasonOf(fn () => svc()->recordPayout($deal, $admin, $usedTrx)))->toBe('trx_used')
        ->and(reasonOf(fn () => svc()->recordPayout($deal, $admin, 'ab')))->toBe('bad_trx');

    $done = svc()->recordPayout($deal, $admin, 'payoutonce1');
    expect(reasonOf(fn () => svc()->recordPayout($done, $admin, 'payoutonce2')))->toBe('wrong_state')
        ->and(Payout::count())->toBe(1);
});

it('enforces one payout per deal and type in the database too', function () {
    [$deal, , , $admin] = dealIn(DealState::Done);

    expect(fn () => Payout::create([
        'deal_id' => $deal->id, 'type' => 'seller_payout', 'method' => 'bkash', 'to_number' => '01711111111',
        'amount' => 1, 'trx_id' => 'OTHERTRX99', 'paid_by' => $admin->id, 'paid_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('stops the payout when the seller has no payout number', function () {
    [$deal, , $seller, $admin] = dealIn(DealState::Payout);
    $seller->forceFill(['payout_number' => null])->save();

    expect(reasonOf(fn () => svc()->recordPayout($deal, $admin, trx())))->toBe('no_payout_account')
        ->and($deal->fresh()->state)->toBe(DealState::Payout);
});

// ---------------------------------------------------------------- refunds

it('refunds the buyer in full when the seller cannot deliver', function () {
    (new SettingsService)->update(['fee_percent' => 2.0]);
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Deliver);

    expect(reasonOf(fn () => svc()->sellerCannotDeliver($deal, $buyer)))->toBe('not_seller');

    $refund = svc()->sellerCannotDeliver($deal, $seller, 'Sorry');
    expect($refund->state)->toBe(DealState::Refund);

    $done = svc()->recordRefund($refund, $admin, 'refund00001');
    $p = $done->payouts()->first();
    expect($done->state)->toBe(DealState::Refunded)
        ->and($p->type)->toBe('buyer_refund')
        ->and($p->amount)->toBe(1500)               // the full amount, the fee is not kept
        ->and($p->to_number)->toBe('01799999999');  // the number the buyer paid from
});

it('lets the buyer ask for a refund only after the delivery deadline', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Deliver);

    expect(reasonOf(fn () => svc()->requestRefundAfterDeadline($deal, $buyer)))->toBe('not_overdue');

    $this->travel(25)->hours();
    expect(reasonOf(fn () => svc()->requestRefundAfterDeadline($deal, $seller)))->toBe('not_buyer')
        ->and(svc()->requestRefundAfterDeadline($deal, $buyer)->state)->toBe(DealState::Refund);
});

// ---------------------------------------------------------------- disputes

it('lets the buyer call the admin while checking, and the seller only during a fix round', function () {
    [$check, $buyer, $seller] = dealIn(DealState::Check);

    expect(reasonOf(fn () => svc()->callAdmin($check, $seller, 'why')))->toBe('wrong_state')
        ->and(reasonOf(fn () => svc()->callAdmin($check, person(), 'why')))->toBe('not_party')
        ->and(reasonOf(fn () => svc()->callAdmin($check, $buyer, '')))->toBe('reason_required')
        ->and(svc()->callAdmin($check, $buyer, 'Not as agreed')->state)->toBe(DealState::Dispute);

    [$redo, , $seller2] = dealIn(DealState::Redo);
    expect(svc()->callAdmin($redo, $seller2, 'Buyer asks for more than agreed')->state)->toBe(DealState::Dispute);
});

it('lets only the admin decide a dispute, with a written reason', function () {
    foreach (['seller' => DealState::Payout, 'refund' => DealState::Refund, 'redo' => DealState::Redo] as $decision => $expected) {
        [$deal, $buyer, , $admin] = dealIn(DealState::Dispute);

        expect(reasonOf(fn () => svc()->decide($deal, $buyer, $decision, 'x')))->toBe('not_admin')
            ->and(reasonOf(fn () => svc()->decide($deal, $admin, $decision, '')))->toBe('note_required')
            ->and(reasonOf(fn () => svc()->decide($deal, $admin, 'coinflip', 'x')))->toBe('bad_decision')
            ->and(svc()->decide($deal, $admin, $decision, 'Checked the chat')->state)->toBe($expected);
    }
});

it('gives the seller a new delivery timer when the admin sends the deal back to a fix round', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, , , $admin] = dealIn(DealState::Dispute);

    $d = svc()->decide($deal, $admin, 'redo', 'Fix the colours');
    expect($d->due_at->equalTo(now()->addHours(24)))->toBeTrue();
});

it('lets the admin release to the seller only after the buyer check deadline', function () {
    [$deal, $buyer, , $admin] = dealIn(DealState::Check);

    expect(reasonOf(fn () => svc()->releaseToSeller($deal, $admin)))->toBe('not_overdue');

    $this->travel(25)->hours();
    expect(reasonOf(fn () => svc()->releaseToSeller($deal, $buyer)))->toBe('not_admin')
        ->and(svc()->releaseToSeller($deal, $admin)->state)->toBe(DealState::Payout);
});

// ---------------------------------------------------------------- admin tools

it('cancels early deals directly and refunds deals where money is held', function () {
    [$pay, , , $admin] = dealIn(DealState::Pay);
    expect(svc()->adminCancel($pay, $admin, 'Asked by both')->state)->toBe(DealState::Cancelled);

    [$check] = dealIn(DealState::Check);
    expect(svc()->adminCancel($check, $admin, 'Fraud report')->state)->toBe(DealState::Refund);

    [$verify] = dealIn(DealState::Verify);
    expect(reasonOf(fn () => svc()->adminCancel($verify, $admin, 'x')))->toBe('reject_payment_first');

    [$done] = dealIn(DealState::Done);
    expect(reasonOf(fn () => svc()->adminCancel($done, $admin, 'x')))->toBe('wrong_state')
        ->and(reasonOf(fn () => svc()->adminCancel($pay, person(), 'x')))->toBe('not_admin')
        ->and(reasonOf(fn () => svc()->adminCancel($check, $admin, '')))->toBe('note_required');
});

it('lets the admin extend one deal with a reason and logs it', function () {
    $this->travelTo(now()->startOfSecond());
    [$deal, $buyer, , $admin] = dealIn(DealState::Deliver);
    $before = $deal->due_at;

    expect(reasonOf(fn () => svc()->extendTime($deal, $buyer, 5, 'x')))->toBe('not_admin')
        ->and(reasonOf(fn () => svc()->extendTime($deal, $admin, 5, '')))->toBe('reason_required')
        ->and(reasonOf(fn () => svc()->extendTime($deal, $admin, 0, 'x')))->toBe('bad_hours')
        ->and(reasonOf(fn () => svc()->extendTime($deal, $admin, 169, 'x')))->toBe('bad_hours');

    $d = svc()->extendTime($deal, $admin, 12, 'Seller is ill');
    expect($d->due_at->equalTo($before->copy()->addHours(12)))->toBeTrue()
        ->and($d->state)->toBe(DealState::Deliver)
        ->and($d->events()->latest('id')->first()->note)->toContain('Seller is ill');

    [$done, , , $admin2] = dealIn(DealState::Done);
    expect(reasonOf(fn () => svc()->extendTime($done, $admin2, 5, 'x')))->toBe('wrong_state');
});

// ---------------------------------------------------------------- ratings, reports, chat

it('allows one rating per side and only on completed deals', function () {
    [$check, $buyer0] = dealIn(DealState::Check);
    expect(reasonOf(fn () => svc()->rate($check, $buyer0, 5)))->toBe('wrong_state');

    [$deal, $buyer, $seller] = dealIn(DealState::Done);

    expect(reasonOf(fn () => svc()->rate($deal, person(), 5)))->toBe('not_party')
        ->and(reasonOf(fn () => svc()->rate($deal, $buyer, 0)))->toBe('bad_stars')
        ->and(reasonOf(fn () => svc()->rate($deal, $buyer, 6)))->toBe('bad_stars');

    svc()->rate($deal, $buyer, 5, 'Fast and clear');
    svc()->rate($deal, $seller, 4);

    $ratings = $deal->ratings()->get();
    expect($ratings)->toHaveCount(2)
        ->and($ratings->firstWhere('rater_id', $buyer->id)->ratee_id)->toBe($seller->id)
        ->and($ratings->firstWhere('rater_id', $seller->id)->ratee_id)->toBe($buyer->id)
        ->and(reasonOf(fn () => svc()->rate($deal, $buyer, 3)))->toBe('already_rated');
});

it('lets only the two sides report a deal', function () {
    [$deal, $buyer] = dealIn(DealState::Check);

    expect(reasonOf(fn () => svc()->report($deal, person(), 'bad')))->toBe('not_party')
        ->and(reasonOf(fn () => svc()->report($deal, $buyer, '')))->toBe('reason_required');

    svc()->report($deal, $buyer, 'Seller asked to pay outside the site');
    expect($deal->fresh()->state)->toBe(DealState::Check)
        ->and(\App\Models\Report::count())->toBe(1);
});

it('lets the buyer, the seller and the admin chat, and nobody else', function () {
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Check);

    foreach ([$buyer, $seller, $admin] as $who) {
        svc()->postMessage($deal, $who, 'hello');
    }

    expect($deal->messages()->count())->toBe(3)
        ->and(reasonOf(fn () => svc()->postMessage($deal, person(), 'hi')))->toBe('not_party')
        ->and(reasonOf(fn () => svc()->postMessage($deal, $buyer, '  ')))->toBe('message_required')
        ->and(reasonOf(fn () => svc()->postMessage($deal, person(['blocked_at' => now()]), 'x')))->toBe('not_party');

    $buyer->forceFill(['blocked_at' => now()])->save();
    expect(reasonOf(fn () => svc()->postMessage($deal, $buyer->fresh(), 'hi')))->toBe('blocked');
});

it('blocks a blocked party from every deal action', function () {
    [$deal, $buyer] = dealIn(DealState::Check);
    $buyer->forceFill(['blocked_at' => now()])->save();

    expect(reasonOf(fn () => svc()->confirmReceived($deal, $buyer->fresh())))->toBe('blocked');
});

// ---------------------------------------------------------------- deadlines

it('cancels a deal when the buyer does not pay in time, as the system', function () {
    [$deal] = dealIn(DealState::Pay);

    $this->travel(11)->hours();
    expect(svc()->processDeadlines()['cancelled'])->toBe(0)
        ->and($deal->fresh()->state)->toBe(DealState::Pay);

    $this->travel(2)->hours();
    expect(svc()->processDeadlines()['cancelled'])->toBe(1);

    $deal->refresh();
    $event = $deal->events()->latest('id')->first();
    expect($deal->state)->toBe(DealState::Cancelled)
        ->and($event->event)->toBe('pay_deadline_missed')
        ->and($event->actor_id)->toBeNull();
});

it('cancels an invitation after it expires', function () {
    [$deal] = dealIn(DealState::Invite);

    $this->travel(8)->days();
    expect(svc()->processDeadlines()['cancelled'])->toBe(1)
        ->and($deal->fresh()->state)->toBe(DealState::Cancelled);
});

it('reminds about a late verification at most once an hour and never cancels it', function () {
    [$deal] = dealIn(DealState::Verify);

    $this->travel(3)->hours();
    expect(svc()->processDeadlines()['reminded'])->toBe(1)
        ->and(svc()->processDeadlines()['reminded'])->toBe(0);

    $this->travel(61)->minutes();
    expect(svc()->processDeadlines()['reminded'])->toBe(1)
        ->and($deal->fresh()->state)->toBe(DealState::Verify)
        ->and($deal->events()->where('event', 'verify_overdue')->count())->toBe(2);
});

it('leaves money-holding deals alone when their time runs out', function () {
    [$deliver] = dealIn(DealState::Deliver);
    [$check] = dealIn(DealState::Check);

    $this->travel(5)->days();
    svc()->processDeadlines();

    expect($deliver->fresh()->state)->toBe(DealState::Deliver)
        ->and($check->fresh()->state)->toBe(DealState::Check);
});

it('runs the deadline command', function () {
    dealIn(DealState::Pay);
    $this->travel(13)->hours();

    $this->artisan('safedeal:process-deadlines')->expectsOutputToContain('Cancelled: 1')->assertExitCode(0);
});

// ---------------------------------------------------------------- the log

it('writes one event for every state change with from, to and who did it', function () {
    [$deal, $buyer, $seller, $admin] = dealIn(DealState::Done);

    $events = $deal->events()->orderBy('id')->get();

    expect($events->pluck('event')->all())->toBe([
        'created', 'accepted', 'payment_submitted', 'payment_confirmed', 'delivered', 'received_confirmed', 'payout_recorded',
    ])
        ->and($events->pluck('to_state')->all())->toBe(['invite', 'pay', 'verify', 'deliver', 'check', 'payout', 'done'])
        ->and($events->pluck('from_state')->all())->toBe([null, 'invite', 'pay', 'verify', 'deliver', 'check', 'payout'])
        ->and($events->pluck('actor_id')->all())->toBe([$buyer->id, $seller->id, $buyer->id, $admin->id, $seller->id, $buyer->id, $admin->id]);
});

it('leaves no half-written deal when a rule fails in the middle', function () {
    [$deal, $buyer] = dealIn(DealState::Pay);
    $before = Payment::count();

    reasonOf(fn () => svc()->submitPayment($deal, $buyer, 'bkash', '01711111111', 'x'));

    expect(Payment::count())->toBe($before)->and($deal->fresh()->state)->toBe(DealState::Pay);
});

it('lets people who are not in a deal do nothing to it', function () {
    [$deal] = dealIn(DealState::Check);
    $stranger = person();

    expect(reasonOf(fn () => svc()->confirmReceived($deal, $stranger)))->toBe('not_buyer')
        ->and(reasonOf(fn () => svc()->requestFix($deal, $stranger, 'x')))->toBe('not_buyer')
        ->and(reasonOf(fn () => svc()->deliver($deal, $stranger, 'x')))->toBe('wrong_state')
        ->and(reasonOf(fn () => svc()->callAdmin($deal, $stranger, 'x')))->toBe('not_party');
});

// ---------------------------------------------------------------- inviting a chosen person

function experienced(): User
{
    $u = person();
    foreach (range(1, 3) as $i) {
        Deal::create(terms() + [
            'code' => 'exp'.$u->id.$i, 'creator_id' => $u->id, 'buyer_id' => $u->id, 'seller_id' => person()->id,
            'pay_hours' => 12, 'verify_hours' => 2, 'deliver_hours' => 24, 'check_hours' => 24, 'max_revisions' => 2,
            'state' => 'done', 'state_changed_at' => now(),
        ]);
    }

    return $u;
}

it('lets only the chosen person accept or decline an invitation', function () {
    $buyer = person();
    $seller = person();
    $other = person();
    $deal = svc()->create($buyer, 'buyer', terms() + ['invitee_id' => $seller->id]);

    expect($deal->invitee_id)->toBe($seller->id)
        ->and(reasonOf(fn () => svc()->accept($deal, $other)))->toBe('not_invitee')
        ->and(reasonOf(fn () => svc()->decline($deal, $other)))->toBe('not_invitee')
        ->and($deal->fresh()->state)->toBe(DealState::Invite);

    $accepted = svc()->accept($deal, $seller);
    expect($accepted->state)->toBe(DealState::Pay)->and($accepted->seller_id)->toBe($seller->id)->and($accepted->buyer_id)->toBe($buyer->id);
});

it('still lets anyone with the link accept when no person was chosen', function () {
    $deal = svc()->create(person(), 'buyer', terms());

    expect($deal->invitee_id)->toBeNull()
        ->and(svc()->accept($deal, person())->state)->toBe(DealState::Pay);
});

it('refuses to invite someone who cannot take part', function (string $who) {
    $creator = person();
    $inviteeId = match ($who) {
        'yourself' => $creator->id,
        'a blocked user' => person(['blocked_at' => now()])->id,
        'a user with an unfinished profile' => person(['profile_completed_at' => null])->id,
        default => 999999,
    };

    expect(reasonOf(fn () => svc()->create($creator, 'buyer', terms() + ['invitee_id' => $inviteeId])))->toBe('bad_invitee');
    expect(Deal::count())->toBe(0);
})->with(['yourself', 'a blocked user', 'a user with an unfinished profile', 'nobody']);

it('stops a deal that is above what the invited new account may use', function () {
    $creator = experienced();
    $newcomer = person();

    expect(reasonOf(fn () => svc()->create($creator, 'buyer', terms(['amount' => 5000]) + ['invitee_id' => $newcomer->id])))->toBe('invitee_limit');

    $deal = svc()->create($creator, 'buyer', terms(['amount' => 2000]) + ['invitee_id' => $newcomer->id]);
    expect(reasonOf(fn () => svc()->editTerms($deal, $creator, terms(['amount' => 5000]))))->toBe('invitee_limit');
});

it('splits the fee by who pays it: buyer pays on top, seller loses it, or half each', function () {
    (new SettingsService)->update(['fee_percent' => 2.0]);
    $mk = fn (string $payer, int $amount) => new App\Models\Deal(['amount' => $amount, 'fee_amount' => (new SettingsService)->feeFor($amount), 'fee_payer' => $payer]);

    $seller = $mk('seller', 500);   // fee 10
    $buyer = $mk('buyer', 500);
    $split = $mk('split', 500);
    $odd = $mk('split', 550);       // fee 11: the buyer takes the extra taka

    expect([$seller->buyerPayAmount(), $seller->sellerPayoutAmount()])->toBe([500, 490])
        ->and([$buyer->buyerPayAmount(), $buyer->sellerPayoutAmount()])->toBe([510, 500])
        ->and([$split->buyerPayAmount(), $split->sellerPayoutAmount()])->toBe([505, 495])
        ->and([$odd->buyerPayAmount(), $odd->sellerPayoutAmount()])->toBe([556, 545]);
});

it('keeps the fee payer on the deal, refuses a bad value and refunds what the buyer really paid', function () {
    (new SettingsService)->update(['fee_percent' => 2.0]);
    $creator = person();
    $data = terms(['amount' => 500, 'fee_payer' => 'buyer']);

    $deal = svc()->create($creator, 'buyer', $data);
    expect($deal->fee_payer)->toBe('buyer')->and($deal->buyerPayAmount())->toBe(510);

    expect(reasonOf(fn () => svc()->create($creator, 'buyer', ['fee_payer' => 'nobody'] + $data)))->toBe('bad_fee_payer');
    expect(svc()->create($creator, 'buyer', array_diff_key($data, ['fee_payer' => 1]))->fee_payer)->toBe('seller');
});

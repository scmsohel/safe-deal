<?php

namespace App\Http\Controllers;

use App\Broadcasting\DealBroadcaster;
use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\Deal;
use App\Services\Deals\ChatPresence;
use App\Services\Deals\DealService;
use App\Services\Settings\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Thin web layer for deals. Every rule lives in App\Services\Deals\DealService;
 * this class only reads the form, calls the service and shows the result.
 */
class DealController extends Controller
{
    /** Form action => service call. The service decides who may do what. */
    public const ACTIONS = [
        'accept', 'decline', 'cancel-invite', 'payment', 'confirm-payment', 'reject-payment',
        'deliver', 'cannot-deliver', 'refund-request', 'received', 'fix', 'call-admin',
        'release', 'decide', 'payout', 'refund', 'admin-cancel', 'extend', 'rate', 'rate-service', 'coupon', 'report',
    ];

    public function __construct(private DealService $deals, private ChatPresence $presence) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Deal::query()->with(['buyer:id,username', 'seller:id,username', 'creator:id,username', 'invitee:id,username']);
        if ($user->is_admin) {
            // Admin sees every deal, with the ones that wait for the admin first.
            $waiting = "'".implode("','", ['verify', 'payout', 'refund', 'dispute'])."'";
            $query->orderByRaw("CASE WHEN state IN ($waiting) THEN 0 ELSE 1 END");
        } else {
            $query->visibleTo($user);
        }
        $deals = $query->latest('id')->limit(100)->get();

        return view('deals.index', ['deals' => $deals, 'version' => $this->listVersion($user)]);
    }

    /** Tiny "did anything change?" answer for the list page. */
    public function indexPulse(Request $request): JsonResponse
    {
        return response()->json(['v' => $this->listVersion($request->user())])->header('Cache-Control', 'no-store');
    }

    /** Same idea for one deal: state, deadline, chat, deliveries, history and ratings. */
    public function pulse(Request $request, Deal $deal): JsonResponse
    {
        $user = $request->user();
        if ($deal->roleOf($user) === null) {
            abort_unless($deal->isOpenInviteFor($user), 404);
        }

        return response()->json(['v' => $this->dealVersion($deal)])->header('Cache-Control', 'no-store');
    }

    /** Chat messages of a deal, newest after ?after=ID. Used by the chat bubble. */
    public function messages(Request $request, Deal $deal): JsonResponse
    {
        $user = $request->user();
        abort_if($deal->roleOf($user) === null, 404);

        $after = max(0, (int) $request->query('after', 0));
        $rows = $deal->messages()->with('user:id,username,is_admin')->where('id', '>', $after)->orderBy('id')->limit(200)->get();

        // The chat box sends ?read=1 while it is open: the person is looking at the messages now.
        if ($request->boolean('read') && $this->presence->markRead($deal, $user)) {
            DealBroadcaster::notify($deal);
        }

        return response()->json(['messages' => $rows->map(fn ($m) => $this->messagePayload($m, $user))->values()] + $this->chatHeader($deal, $user))
            ->header('Cache-Control', 'no-store');
    }

    public function sendMessage(Request $request, Deal $deal): JsonResponse
    {
        $user = $request->user();
        abort_if($deal->roleOf($user) === null, 404);

        try {
            $m = $this->deals->postMessage($deal, $user, $request->string('body')->toString());
        } catch (DealException $e) {
            return response()->json(['error' => $e->userMessage()], 422);
        }

        // What I just wrote, I have read.
        $this->presence->markRead($deal, $user);

        return response()->json(['message' => $this->messagePayload($m->load('user:id,username,is_admin'), $user)]);
    }

    /**
     * What the chat box header shows: the deal name, the other side with online dot and last seen,
     * and how far they read my messages.
     *
     * @return array{title: string, peers: list<array<string, mixed>>, peer_read_id: int, peer_read_at: ?string}
     */
    private function chatHeader(Deal $deal, \App\Models\User $user): array
    {
        $people = $this->presence->peers($deal, $user);
        $read = $this->presence->peerRead($deal, $people);

        return [
            'title' => $deal->title,
            'peers' => array_map(fn ($p) => $this->presence->card($deal, $p), $people),
            'peer_read_id' => $read['id'],
            'peer_read_at' => $read['at'],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function chatSnapshot(Deal $deal, \App\Models\User $user): array
    {
        return $deal->messages()->with('user:id,username,is_admin')->orderBy('id')->limit(200)->get()
            ->map(fn ($m) => $this->messagePayload($m, $user))->values()->all();
    }

    /** @return array{id: int, mine: bool, name: string, body: string, at: string} */
    private function messagePayload(\App\Models\DealMessage $m, \App\Models\User $viewer): array
    {
        return [
            'id' => $m->id,
            'mine' => $m->user_id === $viewer->id,
            'name' => $m->user->is_admin ? __('room.admin') : $m->user->username,
            'body' => $m->body,
            'at' => $m->created_at->copy()->timezone(config('safedeal.display_timezone'))->format('d M, h:i A'),
        ];
    }

    /** A short fingerprint of everything the deal page shows. The page carries it, the browser compares. */
    private function dealVersion(Deal $deal): string
    {
        return md5(implode('|', [
            $deal->state->value, $deal->updated_at?->timestamp, $deal->due_at?->timestamp,
            $deal->deliveries()->max('id'), $deal->events()->max('id'), $deal->ratings()->count(), $deal->serviceReviews()->count(),
        ]));
    }

    private function listVersion(\App\Models\User $user): string
    {
        $query = Deal::query()->select(['id', 'state', 'updated_at']);
        if (! $user->is_admin) {
            $query->visibleTo($user);
        }
        $rows = $query->latest('id')->limit(100)->get()->map(fn ($d) => $d->id.':'.$d->state->value.':'.$d->updated_at?->timestamp);

        return md5($rows->implode(','));
    }

    public function create(Request $request): View
    {
        // After a form error the chosen person is still selected.
        $picked = null;
        $handle = strtolower(ltrim(trim((string) old('invitee')), '@'));
        if ($handle !== '' && ($u = \App\Models\User::where('username', $handle)->first())) {
            $picked = app(\App\Services\Users\UserCardService::class)->card($u);
        }

        return view('deals.create', ['deal' => null, 'picked' => $picked]);
    }

    /**
     * Suggestions while typing a username, a name or a full mobile number. Real people with a finished profile only.
     * A phone number matches only when the whole number is typed (never a part of it), and the number is never sent back,
     * so nobody can use this box to collect or guess numbers.
     */
    public function searchUsers(Request $request): JsonResponse
    {
        $raw = trim($request->string('q')->toString());
        $q = strtolower(ltrim($raw, '@'));
        if (mb_strlen($q) < 2) {
            return response()->json(['users' => []]);
        }
        // "!" is the escape character, so a typed _ or % is matched literally (works on MariaDB and SQLite).
        $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
        $phone = \App\Http\Requests\RegisterRequest::cleanPhone($raw);
        $isPhone = (bool) preg_match('/^01[3-9]\d{8}$/', $phone);

        $users = \App\Models\User::query()
            ->whereNotNull('profile_completed_at')->whereNotNull('username')->whereNull('blocked_at')
            ->where('id', '!=', $request->user()->id)
            ->where(function ($w) use ($like, $isPhone, $phone) {
                $w->whereRaw("username like ? escape '!'", [$like.'%'])->orWhereRaw("lower(name) like ? escape '!'", ['%'.$like.'%']);
                if ($isPhone) {
                    $w->orWhere('phone', $phone);
                }
            })
            ->orderByRaw("case when username like ? escape '!' then 0 else 1 end", [$like.'%'])->orderBy('username')
            ->limit(8)->get();

        return response()->json(['users' => app(\App\Services\Users\UserCardService::class)->cards($users)])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $handle = strtolower(ltrim(trim($request->string('invitee')->toString()), '@'));
        $inviteeId = null;
        if ($handle !== '') {
            $inviteeId = \App\Models\User::where('username', $handle)->value('id');
            if (! $inviteeId) {
                return back()->withInput()->with('error', __('deal.errors.bad_invitee'));
            }
        }

        try {
            $deal = $this->deals->create($request->user(), (string) $request->input('role'), $this->termsInput($request) + ['invitee_id' => $inviteeId, 'coupon' => $request->string('coupon')->toString()]);
        } catch (DealException $e) {
            return back()->withInput()->with($e->flash());
        }

        return redirect()->route('deals.show', $deal->code)->with('status', __('room.flash.created'));
    }

    public function show(Request $request, Deal $deal): View
    {
        $user = $request->user();
        $role = $deal->roleOf($user);

        if ($role === null) {
            // A stranger may only see a still-open invitation made by someone else.
            abort_unless($deal->isOpenInviteFor($user), 404);
        }

        $deal->load(['buyer', 'seller', 'creator', 'invitee', 'deliveries.user', 'events.actor', 'ratings']);

        $settings = app(SettingsService::class);
        $adminNumbers = [];
        foreach (config('safedeal.payout_methods') as $m) {
            if ($n = (string) $settings->get("admin_{$m}_number")) {
                $adminNumbers[$m] = ['number' => $n, 'type' => (string) $settings->get("admin_{$m}_type")];
            }
        }

        return view('deals.show', [
            'deal' => $deal,
            'chatMessages' => $role ? $this->chatSnapshot($deal, $user) : [],
            'chatHeader' => $role ? $this->chatHeader($deal, $user) : null,
            'version' => $this->dealVersion($deal),
            'role' => $role,                       // buyer, seller, admin or null (visitor)
            'isAdmin' => (bool) $user->is_admin,
            'myRole' => $user->id === $deal->buyer_id ? 'buyer' : ($user->id === $deal->seller_id ? 'seller' : null),
            'payment' => $deal->payments()->latest('id')->first(),
            'adminNumbers' => $adminNumbers,
            'expired' => $deal->state === DealState::Invite && $deal->invite_expires_at?->isPast(),
        ]);
    }

    public function edit(Request $request, Deal $deal): View
    {
        abort_unless($deal->creator_id === $request->user()->id && $deal->state === DealState::Invite, 404);

        return view('deals.create', ['deal' => $deal, 'picked' => null]);
    }

    public function update(Request $request, Deal $deal): RedirectResponse
    {
        try {
            $this->deals->editTerms($deal, $request->user(), $this->termsInput($request));
        } catch (DealException $e) {
            return back()->withInput()->with($e->flash());
        }

        return redirect()->route('deals.show', $deal->code)->with('status', __('room.flash.terms_edited'));
    }

    public function act(Request $request, Deal $deal, string $action): RedirectResponse
    {
        abort_unless(in_array($action, self::ACTIONS, true), 404);

        $user = $request->user();
        $s = $this->deals;
        $text = fn (string $k): string => $request->string($k)->toString();
        $digits = fn (string $k): string => $this->englishDigits($text($k));

        try {
            match ($action) {
                'accept' => $s->accept($deal, $user),
                'decline' => $s->decline($deal, $user),
                'cancel-invite' => $s->cancelInvite($deal, $user),
                'payment' => $s->submitPayment($deal, $user, $text('method'), $digits('from_number'), $text('trx_id')),
                'confirm-payment' => $s->confirmPayment($deal, $user),
                'reject-payment' => $s->rejectPayment($deal, $user, $text('note')),
                'deliver' => $s->deliver($deal, $user, $text('body')),
                'cannot-deliver' => $s->sellerCannotDeliver($deal, $user, $text('note')),
                'refund-request' => $s->requestRefundAfterDeadline($deal, $user),
                'received' => $s->confirmReceived($deal, $user),
                'fix' => $s->requestFix($deal, $user, $text('reason')),
                'call-admin' => $s->callAdmin($deal, $user, $text('reason')),
                'release' => $s->releaseToSeller($deal, $user),
                'decide' => $s->decide($deal, $user, $text('decision'), $text('note')),
                'payout' => $s->recordPayout($deal, $user, $text('trx_id')),
                'refund' => $s->recordRefund($deal, $user, $text('trx_id')),
                'admin-cancel' => $s->adminCancel($deal, $user, $text('note')),
                'extend' => $s->extendTime($deal, $user, (int) $digits('hours'), $text('reason')),
                'rate' => $s->rate($deal, $user, (float) $digits('stars'), $text('comment')),
                'rate-service' => $s->rateService($deal, $user, (float) $digits('stars'), $text('comment')),
                'coupon' => $s->applyCoupon($deal, $user, $text('code')),
                'report' => $s->report($deal, $user, $text('reason')),
            };
        } catch (DealException $e) {
            return redirect()->route('deals.show', $deal->code)->withInput()->with($e->flash());
        }

        return redirect()->route('deals.show', $deal->code)->with('status', __('room.flash.'.str_replace('-', '_', $action)));
    }

    /** @return array<string, mixed> */
    private function termsInput(Request $request): array
    {
        return [
            'title' => $request->string('title')->toString(),
            'category' => $request->string('category')->toString(),
            'description' => $request->string('description')->toString(),
            'terms' => $request->string('terms')->toString(),
            'fee_payer' => $request->string('fee_payer', 'split')->toString(),
            'amount' => preg_replace('/[\s,]/', '', $this->englishDigits($request->string('amount')->toString())),
        ];
    }

    /** People may type Bangla digits. The site stores and shows English digits. */
    private function englishDigits(string $value): string
    {
        return strtr($value, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));
    }
}

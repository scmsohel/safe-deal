<?php

namespace App\Http\Controllers;

use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\Deal;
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
        'release', 'decide', 'payout', 'refund', 'admin-cancel', 'extend', 'rate', 'report',
    ];

    public function __construct(private DealService $deals) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Deal::query()->with(['buyer:id,username', 'seller:id,username']);
        if ($user->is_admin) {
            // Admin sees every deal, with the ones that wait for the admin first.
            $waiting = "'".implode("','", ['verify', 'payout', 'refund', 'dispute'])."'";
            $query->orderByRaw("CASE WHEN state IN ($waiting) THEN 0 ELSE 1 END");
        } else {
            $query->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id));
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
            abort_unless($deal->state === DealState::Invite && $user->id !== $deal->creator_id, 404);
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

        return response()->json(['messages' => $rows->map(fn ($m) => $this->messagePayload($m, $user))->values()])
            ->header('Cache-Control', 'no-store');
    }

    public function sendMessage(Request $request, Deal $deal): JsonResponse
    {
        $user = $request->user();
        abort_if($deal->roleOf($user) === null, 404);

        try {
            $m = $this->deals->postMessage($deal, $user, $request->string('body')->toString());
        } catch (DealException $e) {
            return response()->json(['error' => __('deal.errors.'.$e->reason)], 422);
        }

        return response()->json(['message' => $this->messagePayload($m->load('user:id,username,is_admin'), $user)]);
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
            $deal->deliveries()->max('id'), $deal->events()->max('id'), $deal->ratings()->count(),
        ]));
    }

    private function listVersion(\App\Models\User $user): string
    {
        $query = Deal::query()->select(['id', 'state', 'updated_at']);
        if (! $user->is_admin) {
            $query->where(fn ($q) => $q->where('buyer_id', $user->id)->orWhere('seller_id', $user->id));
        }
        $rows = $query->latest('id')->limit(100)->get()->map(fn ($d) => $d->id.':'.$d->state->value.':'.$d->updated_at?->timestamp);

        return md5($rows->implode(','));
    }

    public function create(): View
    {
        return view('deals.create', ['deal' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $deal = $this->deals->create($request->user(), (string) $request->input('role'), $this->termsInput($request));
        } catch (DealException $e) {
            return back()->withInput()->with('error', __('deal.errors.'.$e->reason));
        }

        return redirect()->route('deals.show', $deal->code)->with('status', __('room.flash.created'));
    }

    public function show(Request $request, Deal $deal): View
    {
        $user = $request->user();
        $role = $deal->roleOf($user);

        if ($role === null) {
            // A stranger may only see a still-open invitation made by someone else.
            abort_unless($deal->state === DealState::Invite && $user->id !== $deal->creator_id, 404);
        }

        $deal->load(['buyer', 'seller', 'creator', 'deliveries.user', 'events.actor', 'ratings']);

        $settings = app(SettingsService::class);
        $adminNumbers = [];
        foreach (config('safedeal.payout_methods') as $m) {
            if ($n = (string) $settings->get("admin_{$m}_number")) {
                $adminNumbers[$m] = $n;
            }
        }

        return view('deals.show', [
            'deal' => $deal,
            'chatMessages' => $role ? $this->chatSnapshot($deal, $user) : [],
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

        return view('deals.create', ['deal' => $deal]);
    }

    public function update(Request $request, Deal $deal): RedirectResponse
    {
        try {
            $this->deals->editTerms($deal, $request->user(), $this->termsInput($request));
        } catch (DealException $e) {
            return back()->withInput()->with('error', __('deal.errors.'.$e->reason));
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
                'rate' => $s->rate($deal, $user, (int) $digits('stars'), $text('comment')),
                'report' => $s->report($deal, $user, $text('reason')),
            };
        } catch (DealException $e) {
            return redirect()->route('deals.show', $deal->code)->withInput()->with('error', __('deal.errors.'.$e->reason));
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
            'amount' => preg_replace('/[\s,]/', '', $this->englishDigits($request->string('amount')->toString())),
        ];
    }

    /** People may type Bangla digits. The site stores and shows English digits. */
    private function englishDigits(string $value): string
    {
        return strtr($value, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9)));
    }
}

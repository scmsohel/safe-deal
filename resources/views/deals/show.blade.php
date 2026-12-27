@php
    use App\Enums\DealState;
    $field = 'ui-input mt-1';
    $tz = config('safedeal.display_timezone');
    $fmt = fn ($t) => $t?->copy()->timezone($tz)->format('d M Y, h:i A');
    $state = $deal->state;
    $visitor = $role === null;
    $link = route('deals.show', $deal->code);
@endphp
<x-layouts.app :title="$deal->title.' | '.__('common.site_name')">
    <section id="live-content" class="sd-page"><div class="mx-auto max-w-5xl px-4 py-5">
        <a href="{{ route('deals.index') }}" class="text-sm text-muted hover:text-fg">&larr; {{ auth()->user()->is_admin ? __('room.all_deals') : __('room.my_deals') }}</a>

        @php
            $trackSteps = ['pay', 'verify', 'deliver', 'check', 'payout', 'done'];
            $trackAt = match ($state) {
                DealState::Pay => 0,
                DealState::Verify => 1,
                DealState::Deliver, DealState::Redo => 2,
                DealState::Check, DealState::Dispute => 3,
                DealState::Payout, DealState::Refund => 4,
                DealState::Done => 5,
                default => null,
            };
        @endphp

        {{-- Head: what the deal is, how much, and which step it is on --}}
        <div class="sd-panel mt-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-muted">{{ __('deal.categories.'.$deal->category) }}</p>
                    <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $deal->title }}</h1>
                    <button type="button" class="dr-id" x-data="{ copied: false }" aria-label="{{ __('room.copy') }} {{ __('room.deal_id') }}"
                            @click="navigator.clipboard?.writeText(@js($deal->code)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span>{{ __('room.deal_id') }}: <b>{{ $deal->code }}</b></span>
                        <span class="dr-copy" x-show="!copied" title="{{ __('room.copy') }}"><x-sd-icon name="copy" :size="15" /></span>
                        <span class="dr-copy" x-show="copied" x-cloak title="{{ __('room.copied') }}"><x-sd-icon name="ok" :size="15" /></span>
                    </button>
                </div>
                <div class="dr-money">
                    <x-deals.badge :state="$state" />
                    <p class="dl-amount">৳{{ number_format($deal->amount) }}</p>
                </div>
            </div>

            @if ($trackAt !== null)
                <ol class="dl-steps mt-5" aria-label="{{ __('room.timeline') }}">
                    @foreach ($trackSteps as $i => $st)
                        <li class="{{ $i < $trackAt ? 'is-done' : ($i === $trackAt ? 'is-now' : '') }}" @if ($i === $trackAt) aria-current="step" @endif>
                            <span class="sd-dot">{{ $i + 1 }}</span>
                            <span class="sd-tlabel">{{ __('room.step_'.$st) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

        </div>

        {{-- The panel is rendered first, so its box is left out when this person has nothing to read there. --}}
        @php
            $panel = trim($__env->make('deals._panel', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render());
            $running = $deal->due_at && ! $state->isFinished();
        @endphp

        <div class="dr-cols">
            <div class="dr-main">
                {{-- What to do now --}}
                @if ($panel !== '' || $running)
                    <div class="dr-now">
                        <div class="dr-now-head">
                            <span class="dr-now-icon"><x-sd-icon name="clock" :size="22" /></span>
                            <div class="min-w-0">
                                <p class="font-bold">{{ __('room.now_title') }}</p>
                                @if ($running)
                                    <p class="text-sm">{{ __('room.deadline') }}: {{ $fmt($deal->due_at) }}@if ($deal->isOverdue()) <span class="sd-tag sd-tag-bad">{{ __('room.overdue') }}</span>@endif</p>
                                @endif
                            </div>
                        </div>
                        {!! $panel !!}
                    </div>
                @endif

                {{-- Admin tools --}}
                @if ($isAdmin && ! $state->isFinished())
                    @include('deals._admin_tools')
                @endif

        {{-- Details --}}
        <div class="sd-panel dr-card">
            <div class="dr-info dr-desc">
                <span class="dr-info-icon"><x-sd-icon name="doc" :size="20" /></span>
                <div class="min-w-0">
                    <h2 class="font-semibold">{{ __('room.description') }}</h2>
                    <p class="dr-info-text">{{ $deal->description }}</p>
                </div>
            </div>
            <div class="dr-info dr-terms">
                <span class="dr-info-icon"><x-sd-icon name="lock" :size="20" /></span>
                <div class="min-w-0">
                    <h2 class="font-semibold">{{ __('room.terms') }}</h2>
                    <p class="dr-info-text">{{ $deal->terms }}</p>
                    @if ($state !== DealState::Invite)
                        <p class="dr-info-note">{{ __('room.terms_locked') }}</p>
                    @endif
                </div>
            </div>
        </div>

        @unless ($visitor)
            {{-- Deliveries: all of them inside one box --}}
            @if ($deal->deliveries->isNotEmpty())
                <div class="dr-note">
                    <div class="dr-note-head">
                        <span class="dr-note-face" aria-hidden="true"><x-sd-icon name="doc" :size="18" /></span>
                        <h2 class="min-w-0 flex-1 font-semibold">{{ __('room.deliveries') }}</h2>
                        <span class="dr-note-tag">{{ $deal->deliveries->count() }}</span>
                    </div>
                    <ul class="dr-drops">
                        @foreach ($deal->deliveries as $dl)
                            <li class="{{ $loop->last ? 'is-latest' : '' }}">
                                <p class="text-sm font-semibold">{{ __('room.delivery_no', ['n' => $loop->iteration]) }}
                                    @if ($loop->last && $loop->count > 1) <span class="dr-note-tag ml-1">{{ __('room.latest') }}</span> @endif</p>
                                <p class="truncate text-xs text-muted">{{ $dl->user->username }} · {{ $fmt($dl->created_at) }}</p>
                                <p class="dr-note-text">{{ $dl->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ratings --}}
            @if ($state === DealState::Done)
                @include('deals._ratings')
            @endif

            {{-- Report --}}
            @if ($myRole)
                <details class="sd-panel" style="padding: 14px 18px">
                    <summary class="cursor-pointer text-sm text-muted">{{ __('room.report_title') }}</summary>
                    <div class="mt-3">
                        <x-deals.action :deal="$deal" action="report" :label="__('room.report_send')" tone="neutral">
                            <label for="report_reason" class="text-sm">{{ __('room.report_help') }}</label>
                            <textarea id="report_reason" name="reason" rows="3" maxlength="1000" required class="{{ $field }}"></textarea>
                        </x-deals.action>
                    </div>
                </details>
            @endif
        @endunless
            </div>

            <aside class="dr-side">
                {{-- Money: the line that matters to this person is highlighted --}}
                @php
                    // Someone invited but not yet accepted already has a side: the empty one. Call them "you" too.
                    $viewRole = $myRole ?? ($deal->isOpenInviteFor(auth()->user()) ? ($deal->buyer_id ? 'seller' : 'buyer') : null);
                @endphp
                <div class="sd-panel dr-card">
                    <h2 class="font-semibold">{{ __('room.money_title') }}</h2>
                    <dl class="dr-sum">
                        <div><dt>{{ __('room.price') }}</dt><dd>৳{{ number_format($deal->amount) }}</dd></div>
                        <div><dt>{{ __('room.fee') }} ({{ $deal->fee_payer === $viewRole ? __('room.fee_payer_you') : __('room.fee_payer_'.$deal->fee_payer) }})</dt><dd>৳{{ number_format($deal->fee_amount) }}</dd></div>
                        @if ($deal->coupon_id)
                            <div><dt>{{ __('room.coupon_applied', ['code' => $deal->coupon_code]) }}</dt><dd>-৳{{ number_format($deal->fee_discount) }}</dd></div>
                        @endif
                        <div class="{{ $viewRole === 'buyer' ? 'is-mine' : '' }}"><dt>{{ $viewRole === 'buyer' ? __('room.you_pay') : __('room.buyer_pays') }}</dt><dd>৳{{ number_format($deal->buyerPayAmount()) }}</dd></div>
                        <div class="{{ $viewRole === 'seller' ? 'is-mine' : '' }}"><dt>{{ $viewRole === 'seller' ? __('room.you_get') : __('room.seller_gets') }}</dt><dd>৳{{ number_format($deal->sellerPayoutAmount()) }}</dd></div>
                    </dl>
                </div>

                {{-- A coupon can be added until the money is sent --}}
                @if ($myRole && ! $deal->coupon_id && in_array($deal->state, [\App\Enums\DealState::Invite, \App\Enums\DealState::Pay], true) && ($deal->state === \App\Enums\DealState::Pay || $deal->creator_id === auth()->id()))
                    <div class="sd-panel dr-card">
                        <x-deals.action :deal="$deal" action="coupon" :label="__('room.coupon_apply')">
                            <label for="coupon_code" class="font-semibold">{{ __('room.coupon') }}</label>
                            <input id="coupon_code" name="code" type="text" maxlength="40" autocomplete="off" autocapitalize="characters" class="{{ $field }}" placeholder="{{ __('room.coupon_ph') }}" required>
                            <p class="text-xs text-muted">{{ __('room.coupon_help_pay') }}</p>
                        </x-deals.action>
                    </div>
                @endif

                {{-- The other side only; a visitor or the admin sees both --}}
                @php
                    $others = array_filter(['buyer' => $deal->buyer, 'seller' => $deal->seller], fn ($r) => $r !== $viewRole, ARRAY_FILTER_USE_KEY);
                @endphp
                {{-- The other side as a profile card --}}
                <div>
                    <h2 class="mb-2 font-semibold">{{ __('room.with_whom') }}</h2>
                    @foreach ($others as $r => $p)
                        <p class="mb-1 text-xs text-muted">{{ __('room.'.$r) }}</p>
                        @if ($p && $p->username)
                            <x-profile-card :user="$p" class="mb-3" />
                            <a href="{{ route('profile.card', $p->username) }}" class="sd-btn sd-btn-sm pc-link -mt-1 mb-3 w-full justify-center">{{ __('card.view_profile') }}</a>
                            @if ($p->facebook_url && ! $visitor)
                                <p class="-mt-2 mb-3 text-sm"><a href="{{ $p->facebook_url }}" rel="nofollow noopener" target="_blank" class="text-brand underline">Facebook</a></p>
                            @endif
                        @else
                            <p class="sd-panel dr-card mb-3 text-muted">{{ $p->name ?? __('room.not_yet') }}</p>
                        @endif
                    @endforeach
                </div>

                @unless ($visitor)
            {{-- Timeline --}}
            <div class="sd-panel dr-card">
                <h2 class="font-semibold">{{ __('room.timeline') }}</h2>
                @php
                    // Newest first. Show the latest 5; the older ones open with "show more", like the report box.
                    $history = $deal->events->sortByDesc('id')->filter(fn ($e) => $isAdmin || ! in_array($e->event, ['reported', 'verify_overdue', 'rated', 'rated_service'], true))->values();
                    $recent = $history->take(5);
                    $older = $history->slice(5);
                @endphp
                <ol class="sd-timeline mt-3">
                    @foreach ($recent as $e)
                        <li>
                            <p class="text-sm font-medium">{{ __('room.events.'.$e->event) }}</p>
                            <p class="text-xs text-muted">{{ $e->actor ? ($e->actor->is_admin ? __('room.admin') : $e->actor->username) : __('room.system') }} · {{ $fmt($e->created_at) }}</p>
                            @if ($e->note) <p class="mt-0.5 whitespace-pre-line break-words text-sm text-muted">{{ $e->note }}</p> @endif
                        </li>
                    @endforeach
                </ol>
                @if ($older->isNotEmpty())
                    <details class="dl-more">
                        <summary>{{ __('room.history_more', ['n' => $older->count()]) }}</summary>
                        <ol class="sd-timeline mt-2">
                            @foreach ($older as $e)
                                <li>
                                    <p class="text-sm font-medium">{{ __('room.events.'.$e->event) }}</p>
                                    <p class="text-xs text-muted">{{ $e->actor ? ($e->actor->is_admin ? __('room.admin') : $e->actor->username) : __('room.system') }} · {{ $fmt($e->created_at) }}</p>
                                    @if ($e->note) <p class="mt-0.5 whitespace-pre-line break-words text-sm text-muted">{{ $e->note }}</p> @endif
                                </li>
                            @endforeach
                        </ol>
                    </details>
                @endif
            </div>

                @endunless
            </aside>
        </div>
    </div></section>
    @if ($role)
        <x-deals.chat :deal="$deal" :messages="$chatMessages" :header="$chatHeader" :readonly="$state === DealState::Cancelled" />
    @endif
    <x-auto-refresh :url="route('deals.deal-pulse', $deal->code)" :version="$version" :channels="['deal.'.$deal->code]" />
</x-layouts.app>

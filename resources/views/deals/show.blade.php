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
    <section id="live-content" class="sd-page"><div class="mx-auto max-w-3xl px-4 py-8">
        <a href="{{ route('deals.index') }}" class="text-sm text-muted hover:text-fg">&larr; {{ __('room.my_deals') }}</a>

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

        <div class="sd-panel sd-hero-deal mt-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('deal.categories.'.$deal->category) }} · <span class="font-mono normal-case">{{ $deal->code }}</span></p>
                    <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $deal->title }}</h1>
                </div>
                <x-deals.badge :state="$state" />
            </div>

            <p class="dl-amount mt-4">৳{{ number_format($deal->amount) }}</p>

            @if ($trackAt !== null)
                <ol class="dl-steps mt-6 mb-2" aria-label="{{ __('room.timeline') }}">
                    @foreach ($trackSteps as $i => $st)
                        <li class="{{ $i < $trackAt ? 'is-done' : ($i === $trackAt ? 'is-now' : '') }}" @if ($i === $trackAt) aria-current="step" @endif>
                            <span class="sd-dot">{{ $i + 1 }}</span>
                            <span class="sd-tlabel">{{ __('room.step_'.$st) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <dl class="sd-facts mt-5">
                <div><dt>{{ __('room.buyer_pays') }}</dt><dd>৳{{ number_format($deal->buyerPayAmount()) }}</dd></div>
                <div><dt>{{ __('room.fee') }} · {{ __('room.fee_by') }}: {{ __('room.fee_payer_'.$deal->fee_payer) }}</dt><dd>৳{{ number_format($deal->fee_amount) }}</dd></div>
                <div><dt>{{ __('room.seller_gets') }}</dt><dd>৳{{ number_format($deal->sellerPayoutAmount()) }}</dd></div>
                @if ($deal->due_at && ! $state->isFinished())
                    <div class="{{ $deal->isOverdue() ? 'is-bad' : '' }}">
                        <dt>{{ __('room.deadline') }}</dt>
                        <dd>{{ $fmt($deal->due_at) }}@if ($deal->isOverdue()) <span class="sd-tag sd-tag-bad">{{ __('room.overdue') }}</span>@endif</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Who --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (['buyer' => $deal->buyer, 'seller' => $deal->seller] as $r => $p)
                <div class="sd-party">
                    <span class="sd-avatar" aria-hidden="true">{{ $p ? mb_strtoupper(mb_substr($p->username, 0, 1)) : '?' }}</span>
                    <div class="min-w-0">
                        <p class="text-xs text-muted">{{ __('room.'.$r) }}</p>
                        @if ($p)
                            <p class="truncate font-semibold">{{ $p->username }} <x-verified-badge :on="$p->phone_verified_at !== null" :size="16" />@if ($myRole === $r) <span class="font-normal text-muted">({{ __('room.you') }})</span>@endif</p>
                            <p class="truncate text-sm text-muted">{{ $p->district ? __('districts.'.$p->district) : '' }}
                                @if ($p->facebook_url && ! $visitor) · <a href="{{ $p->facebook_url }}" rel="nofollow noopener" target="_blank" class="text-brand underline">Facebook</a>@endif
                            </p>
                        @else
                            <p class="text-muted">{{ __('room.not_yet') }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- What to do now --}}
        @include('deals._panel')

        {{-- Admin tools --}}
        @if ($isAdmin && ! $state->isFinished())
            @include('deals._admin_tools')
        @endif

        {{-- Details --}}
        <div class="sd-panel mt-6 space-y-5">
            <div>
                <h2 class="font-semibold">{{ __('room.description') }}</h2>
                <p class="mt-1 whitespace-pre-line break-words text-muted">{{ $deal->description }}</p>
            </div>
            <div>
                <h2 class="font-semibold">{{ __('room.terms') }}</h2>
                <p class="mt-1 whitespace-pre-line break-words text-muted">{{ $deal->terms }}</p>
            </div>
        </div>

        @unless ($visitor)
            {{-- Deliveries --}}
            @if ($deal->deliveries->isNotEmpty())
                <div class="mt-8">
                    <h2 class="font-semibold">{{ __('room.deliveries') }}</h2>
                    <ul class="mt-2 space-y-2">
                        @foreach ($deal->deliveries as $dl)
                            <li class="rounded-2xl border border-line bg-surface shadow-sm p-3">
                                <p class="text-xs text-muted">{{ $dl->user->username }} · {{ $fmt($dl->created_at) }}</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $dl->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Ratings --}}
            @if ($state === DealState::Done)
                @include('deals._ratings')
            @endif

            {{-- Timeline --}}
            <div class="mt-8">
                <h2 class="font-semibold">{{ __('room.timeline') }}</h2>
                <ol class="sd-timeline mt-3">
                    @foreach ($deal->events as $e)
                        @continue(! $isAdmin && in_array($e->event, ['reported', 'verify_overdue', 'rated'], true))
                        <li>
                            <p class="text-sm font-medium">{{ __('room.events.'.$e->event) }}</p>
                            <p class="text-xs text-muted">{{ $e->actor ? ($e->actor->is_admin ? __('room.admin') : $e->actor->username) : __('room.system') }} · {{ $fmt($e->created_at) }}</p>
                            @if ($e->note) <p class="mt-0.5 whitespace-pre-line break-words text-sm text-muted">{{ $e->note }}</p> @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Report --}}
            @if ($myRole)
                <details class="sd-panel mt-8" style="padding: 14px 18px">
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
    </div></section>
    @if ($role)
        <x-deals.chat :deal="$deal" :messages="$chatMessages" :header="$chatHeader" :readonly="$state === DealState::Cancelled" />
    @endif
    <x-auto-refresh :url="route('deals.deal-pulse', $deal->code)" :version="$version" :channels="['deal.'.$deal->code]" />
</x-layouts.app>

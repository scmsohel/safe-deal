@php
    use App\Enums\DealState;
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
    $tz = config('safedeal.display_timezone');
    $fmt = fn ($t) => $t?->copy()->timezone($tz)->format('d M Y, h:i A');
    $state = $deal->state;
    $visitor = $role === null;
    $link = route('deals.show', $deal->code);
@endphp
<x-layouts.app :title="$deal->title.' | '.__('common.site_name')">
    <section id="live-content" class="mx-auto max-w-3xl px-4 py-8">
        <a href="{{ route('deals.index') }}" class="text-sm text-muted hover:text-fg">&larr; {{ __('room.my_deals') }}</a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold sm:text-3xl">{{ $deal->title }}</h1>
                <p class="mt-1 text-sm text-muted">{{ __('deal.categories.'.$deal->category) }} · {{ __('room.code') }}: <span class="font-mono">{{ $deal->code }}</span></p>
            </div>
            <x-deals.badge :state="$state" />
        </div>

        {{-- Money and time --}}
        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-xl border border-line bg-surface p-3">
                <dt class="text-xs text-muted">{{ __('room.amount') }}</dt>
                <dd class="text-lg font-bold">৳{{ number_format($deal->amount) }}</dd>
            </div>
            @unless ($visitor)
                <div class="rounded-xl border border-line bg-surface p-3">
                    <dt class="text-xs text-muted">{{ __('room.fee') }}</dt>
                    <dd class="text-lg font-bold">৳{{ number_format($deal->fee_amount) }}</dd>
                </div>
                <div class="rounded-xl border border-line bg-surface p-3">
                    <dt class="text-xs text-muted">{{ __('room.seller_gets') }}</dt>
                    <dd class="text-lg font-bold">৳{{ number_format($deal->sellerPayoutAmount()) }}</dd>
                </div>
            @endunless
            @if ($deal->due_at && ! $state->isFinished())
                <div class="rounded-xl border border-line bg-surface p-3 {{ $deal->isOverdue() ? 'border-red-500' : '' }}">
                    <dt class="text-xs text-muted">{{ __('room.deadline') }}</dt>
                    <dd class="text-sm font-semibold">{{ $fmt($deal->due_at) }}</dd>
                    @if ($deal->isOverdue()) <dd class="text-xs font-medium text-red-700 dark:text-red-300">{{ __('room.overdue') }}</dd> @endif
                </div>
            @endif
        </dl>

        {{-- Who --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach (['buyer' => $deal->buyer, 'seller' => $deal->seller] as $r => $p)
                <div class="rounded-xl border border-line bg-surface p-3">
                    <p class="text-xs text-muted">{{ __('room.'.$r) }}</p>
                    @if ($p)
                        <p class="font-semibold">{{ $p->username }}@if ($myRole === $r) <span class="font-normal text-muted">({{ __('room.you') }})</span>@endif</p>
                        <p class="text-sm text-muted">{{ $p->district ? __('districts.'.$p->district) : '' }}</p>
                        @if ($p->facebook_url && ! $visitor)
                            <a href="{{ $p->facebook_url }}" rel="nofollow noopener" target="_blank" class="text-sm text-brand underline">Facebook</a>
                        @endif
                    @else
                        <p class="text-muted">{{ __('room.not_yet') }}</p>
                    @endif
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
        <div class="mt-8 space-y-4">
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
                            <li class="rounded-xl border border-line bg-surface p-3">
                                <p class="text-xs text-muted">{{ $dl->user->username }} · {{ $fmt($dl->created_at) }}</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $dl->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Chat --}}
            <div class="mt-8">
                <h2 class="font-semibold">{{ __('room.chat') }}</h2>
                @if ($deal->messages->isEmpty())
                    <p class="mt-2 text-sm text-muted">{{ __('room.chat_empty') }}</p>
                @else
                    <ul class="mt-2 space-y-2">
                        @foreach ($deal->messages as $m)
                            <li class="rounded-xl border border-line p-3 {{ $m->user_id === auth()->id() ? 'bg-brand-soft' : 'bg-surface' }}">
                                <p class="text-xs text-muted">{{ $m->user->is_admin ? __('room.admin') : $m->user->username }} · {{ $fmt($m->created_at) }}</p>
                                <p class="mt-1 whitespace-pre-line break-words">{{ $m->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($state !== DealState::Cancelled)
                    <form method="POST" action="{{ route('deals.act', [$deal->code, 'message']) }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <label for="chat_body" class="sr-only">{{ __('room.chat_placeholder') }}</label>
                        <textarea id="chat_body" name="body" rows="2" maxlength="2000" required placeholder="{{ __('room.chat_placeholder') }}" class="{{ $field }} sm:flex-1"></textarea>
                        <button type="submit" class="rounded-lg border border-line px-4 py-2 text-sm font-semibold hover:bg-brand-soft sm:self-end">{{ __('room.send') }}</button>
                    </form>
                    <p class="mt-1 text-xs text-muted">{{ __('room.chat_warning') }}</p>
                @endif
            </div>

            {{-- Ratings --}}
            @if ($state === DealState::Done)
                @include('deals._ratings')
            @endif

            {{-- Timeline --}}
            <div class="mt-8">
                <h2 class="font-semibold">{{ __('room.timeline') }}</h2>
                <ol class="mt-2 space-y-2 border-l border-line pl-4">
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
                <details class="mt-8 rounded-xl border border-line p-3">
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
    </section>
    <x-auto-refresh :url="route('deals.deal-pulse', $deal->code)" :version="$version" :channels="['deal.'.$deal->code]" />
</x-layouts.app>

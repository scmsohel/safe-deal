<x-layouts.app :title="__(auth()->user()->is_admin ? 'room.all_deals' : 'room.my_deals').' | '.__('common.site_name')">
    @php
        $me = auth()->user();
        $group = fn ($d) => match (true) {
            $d->state === \App\Enums\DealState::Done => 'done',
            $d->state->isFinished() => 'closed',
            default => 'running',
        };
        $counts = $deals->countBy($group);
    @endphp
    {{-- The filter lives outside #live-content, so a live update does not reset it. --}}
    <div x-data="{ tab: 'all' }">
    <section id="live-content" class="sd-page"><div class="mx-auto max-w-3xl px-4 py-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ $me->is_admin ? __('room.all_deals') : __('room.my_deals') }}</h1>
            <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary sd-btn-sm">{{ __('room.new_deal') }}</a>
        </div>

        @if ($deals->isEmpty())
            <div class="mt-8 sd-panel text-center" style="border-style: dashed; box-shadow: none">
                <p class="font-semibold">{{ __('room.empty_title') }}</p>
                <p class="mt-1 text-sm text-muted">{{ __('room.empty_text') }}</p>
            </div>
        @else
            <div class="dx-tabs" role="group">
                @foreach (['all' => $deals->count(), 'running' => $counts->get('running', 0), 'done' => $counts->get('done', 0), 'closed' => $counts->get('closed', 0)] as $key => $n)
                    <button type="button" class="dx-tab is-{{ $key }}" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' && 'is-on'" :aria-pressed="tab === '{{ $key }}'">
                        <strong>{{ $n }}</strong><span>{{ __('room.tab_'.$key) }}</span>
                    </button>
                @endforeach
            </div>
            @if ($deals->count() >= 100)
                <p class="mt-2 text-xs text-muted">{{ __('room.latest_only', ['n' => 100]) }}</p>
            @endif

            <ul class="mt-4 space-y-3">
                @foreach ($deals as $d)
                    @php
                        $mine = $me->id === $d->buyer_id ? 'buyer' : ($me->id === $d->seller_id ? 'seller' : null);
                        $invited = $d->state === \App\Enums\DealState::Invite && $d->invitee_id === $me->id;
                        $other = match (true) {
                            $mine === 'buyer' => $d->seller ?? $d->invitee,
                            $mine === 'seller' => $d->buyer ?? $d->invitee,
                            $invited => $d->creator,
                            default => null,
                        };
                        $turn = $d->needsAction($me);
                        $g = $group($d);
                    @endphp
                    <li x-show="tab === 'all' || tab === '{{ $g }}'">
                        <a href="{{ route('deals.show', $d->code) }}" class="sd-deal dx-card is-{{ $g }} {{ $turn ? 'is-turn' : '' }}">
                            <span class="dx-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($other?->username ?? $d->title, 0, 1)) }}</span>
                            <span class="dx-main">
                                <span class="dx-title">{{ $d->title }}</span>
                                <span class="dx-who">
                                    @if ($invited)
                                        {{ __('room.invited_you', ['name' => $d->creator->username]) }}
                                    @elseif ($other)
                                        {{ __($mine === 'buyer' ? 'room.seller' : 'room.buyer') }}: <b>{{ $other->username }}</b>
                                    @else
                                        {{ __('room.buyer') }}: <b>{{ $d->buyer?->username ?? '—' }}</b> · {{ __('room.seller') }}: <b>{{ $d->seller?->username ?? '—' }}</b>
                                    @endif
                                </span>
                                <span class="dx-meta">
                                    @if ($mine) <span class="dx-role">{{ __('room.you_are_'.$mine) }}</span> @endif
                                    <span>{{ $d->created_at?->timezone(config('safedeal.display_timezone'))->format('d M Y') }}</span>
                                    @if ($d->isOverdue()) <span class="dx-late">{{ __('room.overdue') }}</span> @endif
                                </span>
                            </span>
                            <span class="dx-side">
                                <span class="dx-amount">৳{{ number_format($d->amount) }}</span>
                                <x-deals.badge :state="$d->state" />
                                @if ($turn) <span class="sd-tag sd-tag-turn">{{ __('room.your_turn') }}</span> @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @foreach (['running', 'done', 'closed'] as $key)
                @unless ($counts->get($key))
                    <p class="mt-4 text-center text-sm text-muted" x-show="tab === '{{ $key }}'" x-cloak>{{ __('room.tab_empty') }}</p>
                @endunless
            @endforeach
        @endif
    </div></section>
    </div>
    <x-auto-refresh :url="route('deals.pulse')" :version="$version" :channels="array_merge(['user.'.auth()->id()], auth()->user()->is_admin ? ['admins'] : [])" />
</x-layouts.app>

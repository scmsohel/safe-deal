<x-layouts.app :title="__(auth()->user()->is_admin ? 'room.all_deals' : 'room.my_deals').' | '.__('common.site_name')">
    <section id="live-content" class="sd-page"><div class="mx-auto max-w-3xl px-4 py-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ auth()->user()->is_admin ? __('room.all_deals') : __('room.my_deals') }}</h1>
            <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary sd-btn-sm">{{ __('room.new_deal') }}</a>
        </div>

        @if ($deals->isEmpty())
            <div class="mt-8 sd-panel text-center" style="border-style: dashed; box-shadow: none">
                <p class="font-semibold">{{ __('room.empty_title') }}</p>
                <p class="mt-1 text-sm text-muted">{{ __('room.empty_text') }}</p>
            </div>
        @else
            <ul class="mt-6 space-y-3">
                @foreach ($deals as $d)
                    @php
                        $mine = auth()->id() === $d->buyer_id ? 'buyer' : (auth()->id() === $d->seller_id ? 'seller' : null);
                    @endphp
                    <li>
                        <a href="{{ route('deals.show', $d->code) }}" class="sd-deal">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="font-semibold">{{ $d->title }}</p>
                                <span class="flex items-center gap-2">
                                    @if ($d->needsAction(auth()->user()))
                                        <span class="sd-tag sd-tag-turn">{{ __('room.your_turn') }}</span>
                                    @endif
                                    <x-deals.badge :state="$d->state" />
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-muted">
                                ৳{{ number_format($d->amount) }}
                                @if ($mine) · {{ __('room.you_are_'.$mine) }} @endif
                                @if ($d->state === \App\Enums\DealState::Invite && $d->invitee_id === auth()->id()) · {{ __('room.invited_you', ['name' => $d->creator->username]) }} @endif
                                @if ($d->buyer) · {{ __('room.buyer') }}: {{ $d->buyer->username }} @endif
                                @if ($d->seller) · {{ __('room.seller') }}: {{ $d->seller->username }} @endif
                            </p>
                            @if ($d->isOverdue())
                                <p class="mt-1 text-sm font-medium text-red-700 dark:text-red-300">{{ __('room.overdue') }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div></section>
    <x-auto-refresh :url="route('deals.pulse')" :version="$version" :channels="array_merge(['user.'.auth()->id()], auth()->user()->is_admin ? ['admins'] : [])" />
</x-layouts.app>

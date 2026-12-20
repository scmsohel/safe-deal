<x-layouts.app :title="__('room.my_deals').' | '.__('common.site_name')">
    <section id="live-content" class="mx-auto max-w-3xl px-4 py-10">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-3xl font-bold">{{ auth()->user()->is_admin ? __('room.all_deals') : __('room.my_deals') }}</h1>
            <a href="{{ route('deals.create') }}" class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-brand-fg hover:opacity-90">{{ __('room.new_deal') }}</a>
        </div>

        @if ($deals->isEmpty())
            <div class="mt-8 rounded-xl border border-dashed border-line p-8 text-center">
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
                        <a href="{{ route('deals.show', $d->code) }}" class="block rounded-xl border border-line bg-surface p-4 hover:border-brand">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="font-semibold">{{ $d->title }}</p>
                                <span class="flex items-center gap-2">
                                    @if ($d->needsAction(auth()->user()))
                                        <span class="rounded-full bg-accent px-2.5 py-0.5 text-xs font-bold text-black">{{ __('room.your_turn') }}</span>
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
    </section>
    <x-auto-refresh :url="route('deals.pulse')" :version="$version" :channels="array_merge(['user.'.auth()->id()], auth()->user()->is_admin ? ['admins'] : [])" />
</x-layouts.app>

<x-layouts.app :title="$person->name.' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-md px-4 py-8 sd-rise">
        <x-profile-card :user="$person" :download="true" />
        <p class="mt-4 text-center text-sm text-muted">{{ __('card.public_note') }}</p>
        {{-- What helps someone decide before dealing. The full address is for the admin only. --}}
        <div class="sd-panel mt-4">
            <h2 class="text-lg font-bold">{{ __('card.details') }}</h2>
            <dl class="pc-facts">
                <div><dt>{{ __('card.sold') }}</dt><dd>{{ $sold }}</dd></div>
                <div><dt>{{ __('card.bought') }}</dt><dd>{{ $bought }}</dd></div>
                <div><dt>{{ __('card.reviews_count') }}</dt><dd>{{ $reviewCount }}</dd></div>
                @if ($person->district)
                    <div><dt>{{ __('card.district') }}</dt><dd>{{ __('districts.'.$person->district) }}</dd></div>
                @endif
            </dl>
            <h3 class="mt-4 font-semibold">{{ __('card.contact') }}</h3>
            @if ($person->show_phone)
                <ul class="mt-1 space-y-1 text-sm">
                    @if ($person->phone) <li>{{ __('phone.title') }}: <a class="text-brand underline" href="tel:{{ $person->phone }}">{{ $person->phone }}</a></li> @endif
                    @if ($person->whatsapp) <li>WhatsApp: <a class="text-brand underline" target="_blank" rel="nofollow noopener" href="https://wa.me/88{{ $person->whatsapp }}">{{ $person->whatsapp }}</a></li> @endif
                    @if ($person->telegram) <li>Telegram: <a class="text-brand underline" target="_blank" rel="nofollow noopener" href="https://t.me/{{ $person->telegram }}">{{ '@'.$person->telegram }}</a></li> @endif
                    @if ($person->facebook_url) <li><a class="text-brand underline" target="_blank" rel="nofollow noopener" href="{{ $person->facebook_url }}">Facebook</a></li> @endif
                </ul>
            @else
                <p class="mt-1 text-sm text-muted">{{ __('card.contact_hidden') }}</p>
            @endif
        </div>

        {{-- What others wrote after a finished deal --}}
        <h2 class="mt-6 text-lg font-bold">{{ __('card.reviews') }}</h2>
        @forelse ($reviews as $review)
            <article class="sd-panel mt-2">
                <div class="flex items-center justify-between gap-3">
                    <p class="min-w-0 truncate font-semibold">
                        @if ($review->rater?->username)
                            <a href="{{ route('profile.card', $review->rater->username) }}">{{ $review->rater->name }}</a>
                        @else
                            {{ $review->rater?->name }}
                        @endif
                    </p>
                    <x-stars :value="$review->stars" class="shrink-0" />
                </div>
                @if (filled($review->comment))
                    <p class="mt-1 whitespace-pre-line break-words">{{ $review->comment }}</p>
                @endif
                <p class="mt-1 text-xs text-muted">{{ $review->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
            </article>
        @empty
            <p class="sd-panel mt-2 text-center text-muted">{{ __('card.no_reviews') }}</p>
        @endforelse

        @if (auth()->id() === $person->id)
            <p class="mt-2 text-center text-sm"><a href="{{ route('profile.edit') }}" class="text-brand underline">{{ __('card.edit') }}</a></p>
        @endif
    </div></section>
</x-layouts.app>

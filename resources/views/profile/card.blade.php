@php
    $info = app(\App\Services\Users\UserCardService::class)->card($person);
    $initial = mb_strtoupper(mb_substr($person->name ?: $person->username, 0, 1));
@endphp
<x-layouts.app :title="$person->name.' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-lg px-4 py-6 sd-rise">
        {{-- Who this is, what they have done, how to reach them. The address is for the admin only. --}}
        <div class="pv">
            <div class="pv-cover" aria-hidden="true"></div>
            <div class="pv-head">
                <span class="pv-face">
                    @if ($person->avatar_url)
                        <img src="{{ $person->avatar_url }}" alt="" referrerpolicy="no-referrer">
                    @else
                        <span aria-hidden="true">{{ $initial }}</span>
                    @endif
                    <x-verified-badge :on="$info['verified']" :size="24" />
                </span>
                <h1>{{ $person->name }}</h1>
                <p>{{ '@'.$person->username }}{{ $info['district'] ? ' · '.$info['district'] : '' }}</p>
                <p class="pv-tags">
                    <span @class(['pv-tag', 'is-on' => $info['verified']])>{{ $info['verified'] ? '✓ '.__('room.verified') : __('room.unverified') }}</span>
                    <span class="pv-tag">{{ __('card.since', ['date' => $person->created_at->locale(app()->getLocale())->translatedFormat('M Y')]) }}</span>
                </p>
            </div>

            <dl class="pv-stats">
                <div><dt>{{ __('card.sold') }}</dt><dd>{{ $sold }}</dd></div>
                <div><dt>{{ __('card.bought') }}</dt><dd>{{ $bought }}</dd></div>
                <div>
                    <dt>{{ __('card.reviews_count') }} ({{ $reviewCount }})</dt>
                    <dd>{!! $info['rating'] !== null ? '<i>★</i> '.number_format($info['rating'], 1) : '—' !!}</dd>
                </div>
            </dl>

            <div class="pv-contact">
                @if ($person->show_phone)
                    @if ($person->phone) <a href="tel:{{ $person->phone }}" class="is-main"><x-sd-icon name="call" :size="16" />{{ $person->phone }}</a> @endif
                    @if ($person->whatsapp) <a target="_blank" rel="nofollow noopener" href="https://wa.me/88{{ $person->whatsapp }}">WhatsApp</a> @endif
                    @if ($person->telegram) <a target="_blank" rel="nofollow noopener" href="https://t.me/{{ $person->telegram }}" title="{{ '@'.$person->telegram }}">Telegram</a> @endif
                    @if ($person->facebook_url) <a target="_blank" rel="nofollow noopener" href="{{ $person->facebook_url }}">Facebook</a> @endif
                @else
                    <p>{{ __('card.contact_hidden') }}</p>
                @endif
            </div>
        </div>

        <details class="dl-more pv-share">
            <summary>{{ __('card.share') }}</summary>
            <div class="pt-3">
                <x-profile-card :user="$person" :download="true" />
                <p class="mt-3 text-center text-sm text-muted">{{ __('card.public_note') }}</p>
            </div>
        </details>

        {{-- What others wrote after a finished deal --}}
        <h2 class="mt-5 text-lg font-bold">{{ __('card.reviews') }}</h2>
        <div class="pv-reviews">
            @forelse ($reviews as $review)
                <article>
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
                <article class="text-center text-muted">{{ __('card.no_reviews') }}</article>
            @endforelse
        </div>

        @if (auth()->id() === $person->id)
            <p class="mt-3 text-center text-sm"><a href="{{ route('profile.edit') }}" class="text-brand underline">{{ __('card.edit') }}</a></p>
        @endif
    </div></section>
</x-layouts.app>

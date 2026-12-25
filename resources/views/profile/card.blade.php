@php
    $info = app(\App\Services\Users\UserCardService::class)->card($person);
    $tiles = [
        ['ok', __('card.done_total'), $sold + $bought, __('card.split', ['sold' => $sold, 'bought' => $bought])],
        ['star', __('card.rating'), $info['rating'] !== null ? number_format($info['rating'], 1) : '—', null],
        ['chat', __('card.reviews_count'), $reviewCount, null],
        ['home', __('card.district'), $info['district'] ?: '—', null],
    ];
@endphp
<x-layouts.app :title="$person->name.' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-3xl px-4 py-6 sd-rise">
        <div class="mx-auto max-w-md">
            <x-profile-card :user="$person" :download="true" />
            <p class="mt-3 text-center text-sm text-muted">{{ __('card.public_note') }}</p>
        </div>

        <div class="pv-grid">
            {{-- The full address is for the admin only. --}}
            <div class="pv-box">
                <h2><span class="pv-ico"><x-sd-icon name="list" :size="16" /></span>{{ __('card.details') }}</h2>
                <dl class="pv-tiles">
                    @foreach ($tiles as [$icon, $label, $value, $note])
                        <div @class(['pv-tile', 'is-star' => $icon === 'star'])>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                            @if ($note) <dd class="pv-note">{{ $note }}</dd> @endif
                            <span class="pv-mark"><x-sd-icon :name="$icon" :size="16" /></span>
                        </div>
                    @endforeach
                </dl>
                <h3>{{ __('card.contact') }}</h3>
                @if ($person->show_phone)
                    <ul class="pv-contact">
                        @if ($person->phone) <li><x-sd-icon name="call" :size="15" /><a href="tel:{{ $person->phone }}">{{ $person->phone }}</a></li> @endif
                        @if ($person->whatsapp) <li><x-sd-icon name="chat" :size="15" /><a target="_blank" rel="nofollow noopener" href="https://wa.me/88{{ $person->whatsapp }}">{{ $person->whatsapp }}</a><small>WhatsApp</small></li> @endif
                        @if ($person->telegram) <li><x-sd-icon name="send" :size="15" /><a target="_blank" rel="nofollow noopener" href="https://t.me/{{ $person->telegram }}">{{ '@'.$person->telegram }}</a><small>Telegram</small></li> @endif
                        @if ($person->facebook_url) <li><x-sd-icon name="user" :size="15" /><a target="_blank" rel="nofollow noopener" href="{{ $person->facebook_url }}">Facebook</a></li> @endif
                    </ul>
                @else
                    <p class="text-sm text-muted">{{ __('card.contact_hidden') }}</p>
                @endif
            </div>

            {{-- What others wrote after a finished deal: three first, the rest on demand --}}
            <div class="pv-box" x-data="{ all: false }">
                <h2><span class="pv-ico is-star"><x-sd-icon name="star" :size="16" /></span>{{ __('card.reviews') }}</h2>
                @forelse ($reviews as $review)
                    <article class="pv-review" @if ($loop->index >= 3) x-show="all" x-cloak @endif>
                        <span class="pv-av" aria-hidden="true">{{ mb_strtoupper(mb_substr($review->rater?->name ?? '?', 0, 1)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold">
                                @if ($review->rater?->username)
                                    <a href="{{ route('profile.card', $review->rater->username) }}">{{ $review->rater->name }}</a>
                                @else
                                    {{ $review->rater?->name }}
                                @endif
                            </p>
                            <x-stars :value="$review->stars" />
                            @if (filled($review->comment))
                                <p class="whitespace-pre-line break-words text-sm">{{ $review->comment }}</p>
                            @endif
                            <p class="text-xs text-muted">{{ $review->created_at->locale(app()->getLocale())->translatedFormat('d M Y') }}</p>
                        </div>
                    </article>
                @empty
                    <p class="py-6 text-center text-muted">{{ __('card.no_reviews') }}</p>
                @endforelse
                @if ($reviews->count() > 3)
                    <button type="button" class="sd-btn sd-btn-sm pc-link mt-3 self-end" @click="all = !all"
                            x-text="all ? @js(__('card.less_reviews')) : @js(__('card.all_reviews'))">{{ __('card.all_reviews') }}</button>
                @endif
            </div>
        </div>

        @if (auth()->id() === $person->id)
            <p class="mt-4 text-center text-sm"><a href="{{ route('profile.edit') }}" class="text-brand underline">{{ __('card.edit') }}</a></p>
        @endif
    </div></section>
</x-layouts.app>

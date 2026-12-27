@php
    $visible = $deal->ratings->whereNull('hidden_at');
    $mine = $deal->ratings->firstWhere('rater_id', auth()->id());
    $myService = $deal->serviceReviews->firstWhere('user_id', auth()->id());
@endphp
<div class="mt-8">
    <h2 class="font-semibold">{{ __('room.ratings') }}</h2>
    @if ($visible->isNotEmpty())
        <ul class="mt-2 space-y-3">
            @foreach ($visible as $r)
                @php $by = $r->rater_id === $deal->buyer_id ? $deal->buyer : $deal->seller; @endphp
                <li class="dr-note">
                    <div class="dr-note-head">
                        <span class="dr-note-face" aria-hidden="true">{{ mb_strtoupper(mb_substr($by?->name ?? '?', 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $by?->name }}</p>
                            <p class="text-xs text-muted">{{ $r->rater_id === $deal->buyer_id ? __('room.buyer') : __('room.seller') }}</p>
                        </div>
                        <div class="text-right">
                            <x-stars :value="$r->stars" class="text-lg" />
                            <p class="text-xs font-semibold text-muted">{{ $r->stars }} / 5</p>
                        </div>
                    </div>
                    @if ($r->comment) <p class="dr-note-text">{{ $r->comment }}</p> @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($myRole && ! $mine)
        <div class="dr-note mt-3">
            <x-deals.action :deal="$deal" action="rate" :label="__('room.rate_send')">
                <p class="text-center font-semibold">{{ __('room.rate_title') }}</p>
                {{-- A slider lying over the stars: click, drag or use the arrow keys, in half-star steps. --}}
                <div class="text-center" x-data="{ v: 5 }">
                    <span class="sd-star-pick">
                        <span class="sd-star-row" aria-hidden="true" :style="'--fill:' + v * 20 + '%'" style="--fill: 100%">★★★★★</span>
                        <input type="range" name="stars" min="0" max="5" step="0.5" value="5" aria-label="{{ __('room.rate_title') }}"
                               @input="if ($el.value < 1) $el.value = 1; v = Number($el.value)">
                    </span>
                    <p class="text-sm font-bold text-muted"><span x-text="v">5</span> / 5</p>
                </div>
                <label for="rate_comment" class="text-sm">{{ __('room.rate_comment') }}</label>
                <textarea id="rate_comment" name="comment" rows="2" maxlength="500" class="{{ $field }}"></textarea>
            </x-deals.action>
        </div>
    @endif

    {{-- Rating of Safe Deal itself (website and admin). Only the person who wrote it sees it; the admin reads all of them. --}}
    @if ($myRole && $deal->state === \App\Enums\DealState::Done)
        <div class="dr-note mt-3">
            @if ($myService)
                <p class="text-center font-semibold">{{ __('room.service_mine') }}</p>
                <div class="text-center">
                    <x-stars :value="$myService->stars" class="text-lg" />
                    <p class="text-xs font-semibold text-muted">{{ $myService->stars }} / 5</p>
                </div>
                @if ($myService->comment) <p class="dr-note-text">{{ $myService->comment }}</p> @endif
            @else
                <x-deals.action :deal="$deal" action="rate-service" :label="__('room.service_send')">
                    <p class="text-center font-semibold">{{ __('room.service_title') }}</p>
                    <p class="text-center text-xs text-muted">{{ __('room.service_help') }}</p>
                    <div class="text-center" x-data="{ v: 5 }">
                        <span class="sd-star-pick">
                            <span class="sd-star-row" aria-hidden="true" :style="'--fill:' + v * 20 + '%'" style="--fill: 100%">★★★★★</span>
                            <input type="range" name="stars" min="0" max="5" step="0.5" value="5" aria-label="{{ __('room.service_title') }}"
                                   @input="if ($el.value < 1) $el.value = 1; v = Number($el.value)">
                        </span>
                        <p class="text-sm font-bold text-muted"><span x-text="v">5</span> / 5</p>
                    </div>
                    <label for="service_comment" class="text-sm">{{ __('room.rate_comment') }}</label>
                    <textarea id="service_comment" name="comment" rows="2" maxlength="500" class="{{ $field }}"></textarea>
                </x-deals.action>
            @endif
        </div>
    @endif
</div>

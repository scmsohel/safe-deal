@php
    $visible = $deal->ratings->whereNull('hidden_at');
    $mine = $deal->ratings->firstWhere('rater_id', auth()->id());
@endphp
<div class="mt-8">
    <h2 class="font-semibold">{{ __('room.ratings') }}</h2>
    @if ($visible->isNotEmpty())
        <ul class="mt-2 space-y-2">
            @foreach ($visible as $r)
                <li class="rounded-2xl border border-line bg-surface shadow-sm p-3">
                    <p class="text-sm font-semibold">{{ $r->rater_id === $deal->buyer_id ? __('room.buyer') : __('room.seller') }}: {{ str_repeat('★', $r->stars) }}{{ str_repeat('☆', 5 - $r->stars) }} <span class="font-normal text-muted">({{ $r->stars }}/5)</span></p>
                    @if ($r->comment) <p class="mt-1 whitespace-pre-line break-words text-sm text-muted">{{ $r->comment }}</p> @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($myRole && ! $mine)
        <div class="mt-3 rounded-2xl border border-line bg-surface shadow-sm p-4">
            <x-deals.action :deal="$deal" action="rate" :label="__('room.rate_send')">
                <p class="text-sm font-medium">{{ __('room.rate_title') }}</p>
                <div class="flex gap-3">
                    @foreach (range(1, 5) as $n)
                        <label class="flex items-center gap-1 text-sm">
                            <input type="radio" name="stars" value="{{ $n }}" required @checked($n === 5) class="size-4 accent-[var(--brand)]"> {{ $n }}
                        </label>
                    @endforeach
                </div>
                <label for="rate_comment" class="text-sm">{{ __('room.rate_comment') }}</label>
                <textarea id="rate_comment" name="comment" rows="2" maxlength="500" class="{{ $field }}"></textarea>
            </x-deals.action>
        </div>
    @endif
</div>

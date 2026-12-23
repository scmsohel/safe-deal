<x-layouts.app :title="$person->name.' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-md px-4 py-8 sd-rise">
        <x-profile-card :user="$person" :download="true" />
        <p class="mt-4 text-center text-sm text-muted">{{ __('card.public_note') }}</p>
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
                    <p class="shrink-0 text-accent" role="img" aria-label="{{ $review->stars }}/5">{{ str_repeat('★', (int) $review->stars) }}<span class="text-muted">{{ str_repeat('☆', 5 - (int) $review->stars) }}</span></p>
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

<x-layouts.app :title="__('kyc.review_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-6xl px-4 py-5 sd-rise">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('kyc.review_title') }}</h1>

        {{-- Desktop: waiting on the left, recent decisions on the side. --}}
        <div class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div>
        <h2 class="text-lg font-bold">{{ __('kyc.review_waiting') }} ({{ $pending->count() }})</h2>
        @if ($pending->isEmpty())
            <div class="sd-panel mt-2 text-center" style="border-style: dashed; box-shadow: none"><p class="text-muted">{{ __('kyc.review_none') }}</p></div>
        @else
            <ul class="mt-2 space-y-2">
                @foreach ($pending as $s)
                    <li><a href="{{ route('kyc.review.show', $s) }}" class="sd-deal flex flex-wrap items-center justify-between gap-2">
                        <span><span class="font-semibold">{{ $s->full_name }}</span> <span class="text-sm text-muted">{{ '@'.$s->user->username }}</span></span>
                        <span class="text-sm text-muted">{{ __('kyc.submitted') }}: {{ $s->created_at->timezone(config('safedeal.display_timezone'))->format('d M Y, h:i A') }}</span>
                    </a></li>
                @endforeach
            </ul>
        @endif

        </div>

        @if ($recent->isNotEmpty())
            <div>
            <h2 class="text-lg font-bold">{{ __('kyc.review_recent') }}</h2>
            <ul class="mt-2 space-y-2">
                @foreach ($recent as $s)
                    <li><a href="{{ route('kyc.review.show', $s) }}" class="sd-deal flex flex-wrap items-center justify-between gap-2">
                        <span><span class="font-semibold">{{ $s->full_name }}</span> <span class="text-sm text-muted">{{ '@'.$s->user->username }}</span></span>
                        <span class="sd-tag {{ $s->status === 'verified' ? 'sd-tag-good' : 'sd-tag-bad' }}">{{ __('kyc.status_'.$s->status) }}</span>
                    </a></li>
                @endforeach
            </ul>
            </div>
        @endif
        </div>
    </div></section>
</x-layouts.app>

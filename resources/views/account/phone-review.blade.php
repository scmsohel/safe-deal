<x-layouts.app :title="__('phone.review_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-6xl px-4 py-5 sd-rise">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('phone.review_title') }}</h1>
        @error('reason') <p role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

        {{-- Desktop: waiting on the left, recent decisions on the side. --}}
        <div class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div>
        <h2 class="text-lg font-bold">{{ __('kyc.review_waiting') }} ({{ $pending->count() }})</h2>
        @forelse ($pending as $r)
            <div class="sd-panel mt-3 space-y-3">
                <p><span class="font-semibold">{{ $r->user->name }}</span> <span class="text-sm text-muted">{{ '@'.$r->user->username }}</span></p>
                <p>{{ __('phone.current') }}: <span class="font-mono">{{ $r->user->phone ?? __('phone.none') }}</span></p>
                <p>{{ __('phone.new') }}: <span class="font-mono font-semibold">{{ $r->phone }}</span></p>
                <div class="flex flex-wrap items-end gap-3">
                    <form method="POST" action="{{ route('phone.review.approve', $r) }}">
                        @csrf
                        <button type="submit" class="sd-btn sd-btn-primary sd-btn-sm">{{ __('phone.approve') }}</button>
                    </form>
                    <form method="POST" action="{{ route('phone.review.reject', $r) }}" class="flex flex-1 flex-wrap gap-2">
                        @csrf
                        <input name="reason" type="text" required maxlength="500" class="ui-input flex-1" placeholder="{{ __('phone.reason') }}" aria-label="{{ __('phone.reason') }}">
                        <button type="submit" class="sd-btn sd-btn-sm">{{ __('phone.reject') }}</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="sd-panel mt-3 text-center"><p class="text-muted">{{ __('phone.review_none') }}</p></div>
        @endforelse
        </div>

        @if ($recent->isNotEmpty())
            <div>
                <h2 class="text-lg font-bold">{{ __('kyc.review_recent') }}</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($recent as $r)
                        <li class="sd-deal flex flex-wrap items-center justify-between gap-2">
                            <span class="min-w-0">
                                <span class="font-semibold">{{ $r->user->name }}</span> <span class="text-sm text-muted">{{ '@'.$r->user->username }}</span>
                                <span class="block font-mono text-sm">{{ $r->old_phone ?? __('phone.none') }} → {{ $r->phone }}</span>
                                @if ($r->reject_reason) <span class="block break-words text-sm text-muted">{{ $r->reject_reason }}</span> @endif
                                <span class="block text-xs text-muted">{{ $r->reviewed_at?->timezone(config('safedeal.display_timezone'))->format('d M Y, h:i A') }}</span>
                            </span>
                            <span class="sd-tag {{ $r->status === 'approved' ? 'sd-tag-good' : 'sd-tag-bad' }}">{{ __('phone.status_'.$r->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        </div>
    </div></section>
</x-layouts.app>

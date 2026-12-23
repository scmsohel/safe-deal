<x-layouts.app :title="__('phone.review_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-3xl px-4 py-5 sd-rise">
        <h1 class="text-2xl font-bold tracking-tight">{{ __('phone.review_title') }} ({{ $pending->count() }})</h1>
        @error('reason') <p role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror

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
    </div></section>
</x-layouts.app>

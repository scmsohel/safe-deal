<x-layouts.app :title="__('account.dashboard_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-3xl px-4 py-16 sd-rise">
        <div class="flex items-center gap-4">
            @if (auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-14 rounded-full border border-line shadow-sm">
            @endif
            <div>
                <h1 class="text-2xl font-bold">{{ __('account.welcome', ['name' => auth()->user()->name]) }} <x-verified-badge :on="auth()->user()->phone_verified_at !== null" :size="22" /></h1>
                <p class="text-sm text-muted">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <div class="sd-panel mt-8">
            <h2 class="text-lg font-semibold">{{ __('account.next_title') }}</h2>
            <p class="mt-2 text-sm text-muted">{{ __('account.next_text') }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary sd-btn-sm">{{ __('room.new_deal') }}</a>
                <a href="{{ route('deals.index') }}" class="sd-btn sd-btn-ghost sd-btn-sm">{{ __('room.my_deals') }}</a>
            </div>
        </div>
    </div></section>
</x-layouts.app>

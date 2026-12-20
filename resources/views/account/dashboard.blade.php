<x-layouts.app :title="__('account.dashboard_title').' | '.__('common.site_name')">
    <section class="mx-auto max-w-3xl px-4 py-16">
        <div class="flex items-center gap-4">
            @if (auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-14 rounded-full border border-line">
            @endif
            <div>
                <h1 class="text-2xl font-bold">{{ __('account.welcome', ['name' => auth()->user()->name]) }}</h1>
                <p class="text-sm text-muted">{{ auth()->user()->email }}</p>
            </div>
        </div>

        <div class="mt-8 rounded-xl border border-line bg-surface p-5">
            <h2 class="text-lg font-semibold">{{ __('account.next_title') }}</h2>
            <p class="mt-2 text-sm text-muted">{{ __('account.next_text') }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('deals.create') }}" class="rounded-lg bg-brand px-4 py-2.5 text-sm font-semibold text-brand-fg hover:opacity-90">{{ __('room.new_deal') }}</a>
                <a href="{{ route('deals.index') }}" class="rounded-lg border border-line px-4 py-2.5 text-sm font-semibold hover:bg-brand-soft">{{ __('room.my_deals') }}</a>
            </div>
        </div>
    </section>
</x-layouts.app>

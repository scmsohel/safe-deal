<x-layouts.app :title="__('account.dashboard_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-3xl px-4 py-8 sd-rise">
        <div class="flex items-center gap-4">
            @if (auth()->user()->avatar_url)
                <img src="{{ auth()->user()->avatar_url }}" alt="" referrerpolicy="no-referrer" class="size-14 rounded-full border border-line shadow-sm">
            @endif
            <div>
                <h1 class="text-2xl font-bold">{{ __('account.welcome', ['name' => auth()->user()->name]) }} <x-verified-badge :on="auth()->user()->isVerified()" :admin="auth()->user()->is_admin" :size="22" /></h1>
                <p class="text-sm text-muted">{{ auth()->user()->email }}</p>
            </div>
        </div>


        @if (! auth()->user()->is_admin && auth()->user()->kyc_status !== 'verified')
            <div class="sd-panel mt-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-verified-badge :on="false" :size="26" />
                    <div>
                        <p class="font-semibold">{{ __('kyc.status_'.auth()->user()->kyc_status) }}</p>
                        <p class="ui-hint">{{ __('kyc.banner') }}</p>
                    </div>
                </div>
                <a href="{{ route('kyc.show') }}" class="sd-btn sd-btn-primary sd-btn-sm">{{ auth()->user()->kyc_status === 'pending' ? __('kyc.status_pending') : __('kyc.banner_button') }}</a>
            </div>
        @endif

        <div class="sd-panel mt-4">
            <h2 class="text-lg font-semibold">{{ __('account.next_title') }}</h2>
            <p class="mt-2 text-sm text-muted">{{ __('account.next_text') }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary sd-btn-sm">{{ __('room.new_deal') }}</a>
                <a href="{{ route('deals.index') }}" class="sd-btn sd-btn-ghost sd-btn-sm">{{ auth()->user()->is_admin ? __('room.all_deals') : __('room.my_deals') }}</a>
            </div>
        </div>
    </div></section>
</x-layouts.app>

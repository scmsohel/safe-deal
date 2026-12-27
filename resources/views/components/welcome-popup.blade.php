{{-- Pop-up for a new person: a visitor, or a member with no finished deal. Shown once per browser; new text shows it again. --}}
@php
    $settings = app(\App\Services\Settings\SettingsService::class)->all();
    $me = auth()->user();
    $show = (int) $settings['welcome_on'] === 1
        && ! request()->routeIs('login', 'register', 'password.*', 'profile.edit')
        && ($me === null || (! $me->is_admin && ! \App\Models\Deal::query()->where('state', \App\Enums\DealState::Done->value)
            ->where(fn ($q) => $q->where('buyer_id', $me->id)->orWhere('seller_id', $me->id))->exists()));

    // The reader's language; the other one if that box was left empty.
    $lang = app()->getLocale() === 'en' ? 'en' : 'bn';
    $other = $lang === 'en' ? 'bn' : 'en';
    $title = trim((string) $settings["welcome_title_{$lang}"]) ?: trim((string) $settings["welcome_title_{$other}"]);
    $text = trim((string) $settings["welcome_msg_{$lang}"]) ?: trim((string) $settings["welcome_msg_{$other}"]);
    $code = strtoupper(trim((string) $settings['welcome_code']));
    $version = md5(implode('|', [$settings['welcome_title_bn'], $settings['welcome_title_en'], $settings['welcome_msg_bn'], $settings['welcome_msg_en'], $code]));
@endphp

@if ($show && $text !== '')
    <div x-data="{
            open: false,
            copied: false,
            init() {
                try { if (localStorage.getItem('sd-welcome') === '{{ $version }}') return } catch (e) {}
                setTimeout(() => this.open = true, 900);
            },
            close() { this.open = false; try { localStorage.setItem('sd-welcome', '{{ $version }}') } catch (e) {} },
         }"
         x-show="open" x-cloak x-transition.opacity @keydown.escape.window="if (open) close()"
         class="sd-welcome fixed inset-0 z-50 grid place-items-center p-4" style="background: rgba(0,0,0,.45)">
        <div role="dialog" aria-modal="true" aria-labelledby="welcome-title" class="sd-panel w-full max-w-sm text-center" @click.outside="if (open) close()">
            <p style="font-size: 2.5rem; line-height: 1" aria-hidden="true">🎁</p>
            <h2 id="welcome-title" class="mt-2 text-xl font-bold">{{ $title }}</h2>
            <p class="mt-2 text-sm" style="white-space: pre-line">{{ $text }}</p>

            @if ($code !== '')
                <p class="mt-4 text-xs">{{ __('common.welcome_code') }}</p>
                <div style="margin-top: .35rem; display: flex; align-items: center; justify-content: center; gap: .5rem; padding: .6rem; border: 2px dashed #10b981; border-radius: 12px">
                    <strong style="font-size: 1.25rem; letter-spacing: .08em">{{ $code }}</strong>
                    <button type="button" class="sd-btn sd-btn-sm" @click="navigator.clipboard?.writeText('{{ $code }}').then(() => copied = true)">
                        <span x-show="!copied">{{ __('common.welcome_copy') }}</span><span x-show="copied" x-cloak>{{ __('common.welcome_copied') }}</span>
                    </button>
                </div>
            @endif

            <div class="mt-5" style="display: flex; flex-wrap: wrap; justify-content: center; gap: .6rem">
                <a href="{{ $me ? route('deals.create') : route('register') }}" class="sd-btn sd-btn-primary" @click="close()">
                    {{ $me ? __('common.welcome_start') : __('common.welcome_signup') }}
                </a>
                <button type="button" class="sd-btn" @click="close()">{{ __('common.welcome_close') }}</button>
            </div>
        </div>
    </div>
@endif

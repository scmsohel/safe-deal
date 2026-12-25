<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (\App\Broadcasting\DealBroadcaster::enabled())
        <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    @endif
    <title>{{ $title ?? __('common.site_name') }}</title>
    <meta name="description" content="{{ $description ?? __('home.meta_description') }}">

    {{-- Set dark mode before first paint so the page does not flash white. --}}
    <script>
        document.documentElement.classList.add('js');
        try {
            var t = localStorage.getItem('theme');
            if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>
    <script>
        try {
            if (!sessionStorage.getItem('splash')) { document.documentElement.classList.add('splash'); sessionStorage.setItem('splash', '1'); }
        } catch (e) {}
    </script>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" type="image/png" href="{{ asset('images/icon-192.png') }}" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-dvh bg-bg text-fg antialiased flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-brand focus:px-3 focus:py-2 focus:text-brand-fg">
        {{ __('common.skip_to_content') }}
    </a>

    <x-splash />
    <x-confirm-dialog />

    <p class="sd-beta">{{ __('common.beta_notice') }}</p>

    @if (session('popup'))
        <div x-data="{ open: true }" x-show="open" x-cloak @keydown.escape.window="open = false"
             class="fixed inset-0 z-50 grid place-items-center p-4" style="background: rgba(0,0,0,.45)">
            <div role="alertdialog" aria-modal="true" aria-labelledby="popup-title" class="sd-panel w-full max-w-sm text-center" @click.outside="open = false">
                <h2 id="popup-title" class="text-lg font-bold">{{ session('popup')['title'] }}</h2>
                <p class="mt-2 text-sm">{{ session('popup')['text'] }}</p>
                <button type="button" class="sd-btn sd-btn-primary mt-4" @click="open = false" x-init="$nextTick(() => $el.focus())">{{ __('deal.popup_close') }}</button>
            </div>
        </div>
    @endif

    <x-toasts />

    <header x-data="{ open: false }" class="sd-header">
        <div class="sd-wrap sd-bar">
            <a href="{{ route('home') }}" class="sd-brand">
                <img class="sd-logo" src="{{ asset('images/logo.webp') }}" alt="" width="38" height="38">
                {{ __('common.site_name') }}
            </a>

            <nav class="sd-nav" aria-label="Main">
                <a href="{{ route('home') }}#how">{{ __('common.nav_how') }}</a>
                <a href="{{ route('home') }}#safety">{{ __('common.nav_safety') }}</a>
                <a href="{{ route('home') }}#fee">{{ __('common.nav_fee') }}</a>
                <a href="{{ route('home') }}#faq">{{ __('common.nav_faq') }}</a>
            </nav>

            <div class="sd-actions">
                <x-notice-bell />

                {{-- One short button (BN / EN): it shows the language you can switch to. --}}
                @foreach (config('safedeal.locales') as $code => $name)
                    @continue($code === app()->getLocale())
                    <a href="{{ route('lang', $code) }}" class="sd-iconbtn" title="{{ $name }}" aria-label="{{ __('common.language') }}: {{ $name }}">
                        <span class="sd-langcode">{{ strtoupper($code) }}</span>
                    </a>
                @endforeach

                <button type="button" class="sd-iconbtn"
                        x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        @click="dark = !dark; document.documentElement.classList.toggle('dark', dark); try { localStorage.setItem('theme', dark ? 'dark' : 'light') } catch (e) {}"
                        :aria-label="dark ? @js(__('common.theme_light')) : @js(__('common.theme_dark'))">
                    <svg x-show="!dark" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.800A9 9 0 1111.200 3a7 7 0 009.800 9.800z"/></svg>
                    <svg x-show="dark" x-cloak width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.900 4.900l1.400 1.400M17.700 17.700l1.400 1.400M2 12h2M20 12h2M4.900 19.100l1.400-1.400M17.700 6.300l1.400-1.400"/></svg>
                </button>

                @auth
                    @php
                        $me = auth()->user();
                        // Requests waiting for the admin: a number on each menu line, a dot on the photo.
                        $waitKyc = $me->is_admin ? \App\Models\KycSubmission::where('status', 'pending')->count() : 0;
                        $waitPhone = $me->is_admin ? \App\Models\PhoneRequest::where('status', 'pending')->count() : 0;
                    @endphp
                    <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary sd-btn-sm sd-newdeal" aria-label="{{ __('room.new_deal') }}">
                        <x-sd-icon name="plus" :size="16" /><span>{{ __('room.new_deal') }}</span>
                    </a>

                    <div class="sd-user" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                        <button type="button" class="sd-userbtn" @click="menu = !menu; open = false" :aria-expanded="menu" aria-label="{{ __('account.profile_title') }}">
                            @if ($me->avatar_url)
                                <img src="{{ $me->avatar_url }}" alt="" referrerpolicy="no-referrer">
                            @else
                                <span class="sd-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
                            @endif
                            <x-verified-badge :on="$me->isVerified()" :admin="$me->is_admin" :size="17" />
                            @if ($waitKyc + $waitPhone > 0)
                                <span class="sd-userdot" aria-hidden="true"></span>
                            @endif
                        </button>

                        <div class="sd-drop" x-show="menu" x-cloak x-transition.opacity>
                            <p class="sd-drop-name">{{ $me->name }}<small>{{ $me->is_admin ? __('room.admin') : ($me->isVerified() ? __('room.verified') : __('room.unverified')) }}</small></p>
                            <a href="{{ route('deals.index') }}"><x-sd-icon name="list" :size="17" />{{ $me->is_admin ? __('room.all_deals') : __('room.my_deals') }}</a>
                            @if ($me->username && $me->profile_completed_at)
                                <a href="{{ route('profile.card', $me->username) }}"><x-sd-icon name="doc" :size="17" />{{ __('card.my_card') }}</a>
                            @endif
                            <a href="{{ route('profile.edit') }}"><x-sd-icon name="user" :size="17" />{{ __('account.profile_title') }}</a>
                            @unless ($me->is_admin)
                                <a href="{{ route('kyc.show') }}"><x-sd-icon name="shield" :size="17" />{{ __('kyc.nav') }}</a>
                            @endunless
                            @if ($me->is_admin)
                                <a href="{{ url('/admin') }}"><x-sd-icon name="list" :size="17" />{{ __('admin.panel') }}</a>
                                <a href="{{ route('kyc.review') }}"><x-sd-icon name="shield" :size="17" />{{ __('kyc.review_title') }}@if ($waitKyc)<span class="sd-count">{{ $waitKyc }}</span>@endif</a>
                                <a href="{{ route('phone.review') }}"><x-sd-icon name="phone" :size="17" />{{ __('phone.review_title') }}@if ($waitPhone)<span class="sd-count">{{ $waitPhone }}</span>@endif</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"><x-sd-icon name="logout" :size="17" />{{ __('account.logout') }}</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="sd-link">{{ __('account.nav_login') }}</a>
                    <a href="{{ route('register') }}" class="sd-btn sd-btn-primary sd-btn-sm sd-hide-xs">{{ __('account.nav_register') }}</a>
                @endauth

                <button type="button" class="sd-iconbtn sd-menubtn" @click="open = !open" :aria-expanded="open" aria-label="{{ __('common.menu') }}">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
            </div>
        </div>

        <nav x-show="open" x-cloak @click="open = false" class="sd-menu md:hidden" aria-label="Mobile">
            <div class="sd-wrap">
                <a href="{{ route('home') }}#how">{{ __('common.nav_how') }}</a>
                <a href="{{ route('home') }}#safety">{{ __('common.nav_safety') }}</a>
                <a href="{{ route('home') }}#fee">{{ __('common.nav_fee') }}</a>
                <a href="{{ route('home') }}#faq">{{ __('common.nav_faq') }}</a>
                @auth
                    <a href="{{ route('deals.index') }}">{{ auth()->user()->is_admin ? __('room.all_deals') : __('room.my_deals') }}</a>
                    <a href="{{ route('dashboard') }}">{{ __('account.dashboard') }}</a>
                    @unless (auth()->user()->is_admin)
                        <a href="{{ route('kyc.show') }}">{{ __('kyc.nav') }}</a>
                    @endunless
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('kyc.review') }}">{{ __('kyc.review_title') }}</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">{{ __('account.nav_login') }}</a>
                    <a href="{{ route('register') }}">{{ __('account.nav_register') }}</a>
                @endauth
            </div>
        </nav>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="sd-footer">
        <div class="sd-wrap">
            <div class="sd-fgrid">
                <div>
                    <a href="{{ route('home') }}" class="sd-brand">
                        <img class="sd-logo" src="{{ asset('images/logo.webp') }}" alt="" width="38" height="38">
                        {{ __('common.site_name') }}
                    </a>
                    <p class="sd-muted sd-small" style="margin-top: 12px; max-width: 26em;">{{ __('common.footer_note') }}</p>
                </div>
                <div>
                    <h4>{{ __('home.footer_service') }}</h4>
                    <ul>
                        @auth
                            <li><a href="{{ route('deals.create') }}">{{ __('room.new_deal') }}</a></li>
                            <li><a href="{{ route('deals.index') }}">{{ auth()->user()?->is_admin ? __('room.all_deals') : __('room.my_deals') }}</a></li>
                            <li><a href="{{ route('profile.edit') }}">{{ __('account.profile_title') }}</a></li>
                        @else
                            <li><a href="{{ route('register') }}">{{ __('account.nav_register') }}</a></li>
                            <li><a href="{{ route('login') }}">{{ __('account.nav_login') }}</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <h4>{{ __('home.footer_payments') }}</h4>
                    <ul>
                        <li><span>bKash</span></li>
                        <li><span>Nagad</span></li>
                        <li><span>Rocket</span></li>
                    </ul>
                </div>
            </div>
            <div class="sd-fine">
                <p>&copy; {{ date('Y') }} {{ __('common.site_name') }}. {{ __('common.rights') }}.</p>
                <p>{{ __('home.footer_trademark') }}</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>

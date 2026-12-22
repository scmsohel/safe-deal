@php
    $field = 'sd-input mt-1';
@endphp
<x-layouts.app :title="__('account.login_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-md px-4 py-12 sd-rise">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('account.login_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.login_intro') }}</p>

        <div class="sd-panel mt-6">
            @include('auth._google')

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="identifier" class="font-medium">{{ __('account.identifier') }}</label>
                    <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required autofocus class="{{ $field }}">
                    @error('identifier') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="password" class="font-medium">{{ __('account.password') }}</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" required class="{{ $field }} pr-20">
                        <button type="button" @click="show = !show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-sm text-muted hover:text-fg" x-text="show ? @js(__('account.password_hide')) : @js(__('account.password_show'))">{{ __('account.password_show') }}</button>
                    </div>
                    @error('password') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    <p class="mt-2 text-sm"><a href="{{ route('password.request') }}" class="text-brand hover:underline">{{ __('account.forgot_link') }}</a></p>
                </div>

                <label class="flex items-start gap-3">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="mt-1 size-4 accent-[var(--brand)]">
                    <span class="text-sm">{{ __('account.remember') }}</span>
                </label>

                <button type="submit" class="sd-btn sd-btn-primary sd-btn-block">{{ __('account.login_button') }}</button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">{{ __('account.no_account') }} <a href="{{ route('register') }}" class="font-semibold text-brand hover:underline">{{ __('account.register_link') }}</a></p>
        </div>
    </div></section>
</x-layouts.app>

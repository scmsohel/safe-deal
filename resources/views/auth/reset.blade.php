@php
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
@endphp
<x-layouts.app :title="__('account.reset_title').' | '.__('common.site_name')">
    <section class="mx-auto max-w-md px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('account.reset_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.reset_intro') }}</p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="font-medium">{{ __('account.email') }}</label>
                <input id="email" name="email" type="email" value="{{ $email }}" autocomplete="email" autocapitalize="none" spellcheck="false" required class="{{ $field }}">
                @error('email') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="code" class="font-medium">{{ __('account.code') }}</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required autofocus class="{{ $field }} text-center text-2xl tracking-[0.4em]" placeholder="000000">
                @error('code') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div x-data="{ show: false }" class="space-y-5">
                <div>
                    <label for="password" class="font-medium">{{ __('account.new_password') }}</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" required minlength="8" class="{{ $field }} pr-20">
                        <button type="button" @click="show = !show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-sm text-muted hover:text-fg" x-text="show ? @js(__('account.password_hide')) : @js(__('account.password_show'))">{{ __('account.password_show') }}</button>
                    </div>
                    <p class="mt-1 text-sm text-muted">{{ __('account.password_help') }}</p>
                    @error('password') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="font-medium">{{ __('account.password_confirm') }}</label>
                    <input id="password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" required class="{{ $field }}">
                </div>
            </div>

            <button type="submit" class="w-full rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg hover:opacity-90">{{ __('account.reset_button') }}</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted">{{ __('account.no_code') }} <a href="{{ route('password.request') }}" class="font-semibold text-brand hover:underline">{{ __('account.send_again') }}</a></p>
    </section>
</x-layouts.app>

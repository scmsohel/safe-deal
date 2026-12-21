@php
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
@endphp
<x-layouts.app :title="__('account.forgot_title').' | '.__('common.site_name')">
    <section class="mx-auto max-w-md px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('account.forgot_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.forgot_intro') }}</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="font-medium">{{ __('account.email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" required autofocus class="{{ $field }}">
                @error('email') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="w-full rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg hover:opacity-90">{{ __('account.forgot_button') }}</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted"><a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">{{ __('account.back_login') }}</a></p>
    </section>
</x-layouts.app>

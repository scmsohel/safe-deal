@php
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
@endphp
<x-layouts.app :title="__('account.register_title').' | '.__('common.site_name')">
    <section class="mx-auto max-w-md px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('account.register_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.register_intro') }}</p>

        <div class="mt-8">
            @include('auth._google')

            <form method="POST" action="{{ route('register.store') }}" class="space-y-5" novalidate>
                @csrf
                <div>
                    <label for="name" class="font-medium">{{ __('account.name') }}</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus class="{{ $field }}">
                    @error('name') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="username" class="font-medium">{{ __('account.username') }}</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" required class="{{ $field }}" placeholder="rahim_01">
                    <p class="mt-1 text-sm text-muted">{{ __('account.username_help') }}</p>
                    @error('username') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="font-medium">{{ __('account.email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" required class="{{ $field }}" placeholder="name@example.com">
                    @error('email') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="font-medium">{{ __('account.phone') }}</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" autocomplete="tel" required class="{{ $field }}" placeholder="01XXXXXXXXX">
                    <p class="mt-1 text-sm text-muted">{{ __('account.phone_help') }}</p>
                    @error('phone') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }" class="space-y-5">
                    <div>
                        <label for="password" class="font-medium">{{ __('account.password') }}</label>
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

                <button type="submit" class="w-full rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg hover:opacity-90">{{ __('account.register_button') }}</button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">{{ __('account.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-brand hover:underline">{{ __('account.login_title') }}</a></p>
        </div>
    </section>
</x-layouts.app>

@php
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
@endphp
<x-layouts.app :title="__('account.profile_title').' | '.__('common.site_name')">
    <section class="mx-auto max-w-2xl px-4 py-12">
        <h1 class="text-3xl font-bold">{{ __('account.profile_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.profile_intro') }}</p>

        <form method="POST" action="{{ route('profile.update') }}" class="mt-8 space-y-6" novalidate>
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="font-medium">{{ __('account.name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" required class="{{ $field }}">
                @error('name') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="username" class="font-medium">{{ __('account.username') }}</label>
                <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" autocomplete="username" required class="{{ $field }}" placeholder="rahim_01">
                <p class="mt-1 text-sm text-muted">{{ __('account.username_help') }}</p>
                @error('username') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="district" class="font-medium">{{ __('account.district') }}</label>
                <select id="district" name="district" required class="{{ $field }}">
                    <option value="">{{ __('account.district_choose') }}</option>
                    @foreach (config('safedeal.districts') as $d)
                        <option value="{{ $d }}" @selected(old('district', $user->district) === $d)>{{ __('districts.'.$d) }}</option>
                    @endforeach
                </select>
                @error('district') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="facebook_url" class="font-medium">{{ __('account.facebook') }} <span class="font-normal text-muted">({{ __('account.optional') }})</span></label>
                <input id="facebook_url" name="facebook_url" type="url" value="{{ old('facebook_url', $user->facebook_url) }}" class="{{ $field }}" placeholder="https://facebook.com/...">
                @error('facebook_url') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <fieldset class="rounded-xl border border-line bg-surface p-4">
                <legend class="px-2 font-semibold">{{ __('account.payout_title') }}</legend>
                <p class="text-sm text-muted">{{ __('account.payout_help') }}</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="payout_method" class="font-medium">{{ __('account.payout_method') }}</label>
                        <select id="payout_method" name="payout_method" required class="{{ $field }}">
                            <option value="">{{ __('account.choose') }}</option>
                            @foreach (config('safedeal.payout_methods') as $m)
                                <option value="{{ $m }}" @selected(old('payout_method', $user->payout_method) === $m)>{{ __('account.methods.'.$m) }}</option>
                            @endforeach
                        </select>
                        @error('payout_method') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="payout_number" class="font-medium">{{ __('account.payout_number') }}</label>
                        <input id="payout_number" name="payout_number" type="tel" inputmode="numeric" value="{{ old('payout_number', $user->payout_number ?? $user->phone) }}" required class="{{ $field }}" placeholder="01XXXXXXXXX">
                        @error('payout_number') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="rules" value="1" required @checked(old('rules', $user->rules_accepted_at)) class="mt-1 size-4 accent-[var(--brand)]">
                    <span class="text-sm">{{ __('account.rules_accept') }}</span>
                </label>
                @error('rules') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg hover:opacity-90">{{ __('account.save') }}</button>
        </form>
    </section>
</x-layouts.app>

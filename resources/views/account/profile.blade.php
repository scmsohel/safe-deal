@php
    $field = 'ui-input mt-1';
@endphp
<x-layouts.app :title="__('account.profile_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-6xl px-4 py-6 sd-rise">
        <h1 class="text-3xl font-bold">{{ __('account.profile_title') }}</h1>
        <p class="mt-2 text-muted">{{ __('account.profile_intro') }}</p>

        <div class="mt-4 grid items-start gap-4 lg:grid-cols-5">
        <form method="POST" action="{{ route('profile.update') }}" class="sd-panel space-y-5 lg:col-span-3" novalidate>
            @csrf
            @method('PUT')

            <p class="ui-hint">{{ __('account.required_note') }}</p>
            @if ($errors->any())
                <p role="alert" class="rounded-lg bg-red-100 p-3 text-sm text-red-900 dark:bg-red-950 dark:text-red-100">{{ __('account.fix_errors') }}</p>
            @elseif ($user->profile_completed_at && $user->missingInfo())
                @php
                    $labels = ['phone' => __('phone.title'), 'district' => __('account.district'), 'address' => __('account.address'), 'whatsapp' => __('account.whatsapp'), 'payout_number' => __('account.payout_number')];
                @endphp
                <p class="rounded-lg bg-accent-soft p-3 text-sm">{{ __('account.missing', ['list' => implode(', ', array_map(fn ($f) => $labels[$f], $user->missingInfo()))]) }}</p>
            @endif

            <div>
                <label for="name" class="ui-lbl">{{ __('account.name') }} <span class="ui-req" aria-hidden="true">*</span></label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" autocomplete="name" required class="{{ $field }}">
                @error('name') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="username" class="ui-lbl">{{ __('account.username') }} <span class="ui-req" aria-hidden="true">*</span></label>
                <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" autocomplete="username" required class="{{ $field }}" placeholder="rahim_01">
                <p class="ui-hint">{{ __('account.username_help') }}</p>
                @error('username') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            {{-- Mobile number: the first one is saved at once, a change waits for the admin --}}
            <div x-data="{ change: @js($errors->has('new_phone')) }">
                @if ($user->phone)
                    <div class="flex items-center justify-between gap-3">
                        <label for="current_phone" class="ui-lbl">{{ __('phone.title') }} <span class="ui-req" aria-hidden="true">*</span></label>
                        <button type="button" class="text-sm text-brand underline" @click="change = !change" :aria-expanded="change">{{ __('phone.change') }}</button>
                    </div>
                    <input id="current_phone" type="tel" value="{{ $user->phone }}" readonly class="{{ $field }}">
                    @if ($phoneRequest?->status === 'pending')
                        <p class="mt-2 rounded-lg bg-accent-soft p-2 text-sm">{{ __('phone.waiting', ['phone' => $phoneRequest->phone]) }}</p>
                    @elseif ($phoneRequest?->status === 'rejected')
                        <p class="mt-2 rounded-lg bg-accent-soft p-2 text-sm">{{ __('phone.rejected', ['phone' => $phoneRequest->phone, 'reason' => $phoneRequest->reject_reason]) }}</p>
                    @endif
                    <div x-show="change" x-cloak class="mt-2">
                        <label for="new_phone" class="ui-lbl">{{ __('phone.new') }}</label>
                        <input id="new_phone" name="new_phone" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('new_phone') }}" class="{{ $field }}" placeholder="01XXXXXXXXX">
                        <p class="ui-hint">{{ __('phone.help') }}</p>
                        @error('new_phone') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                @else
                    <label for="phone" class="ui-lbl">{{ __('phone.title') }} <span class="ui-req" aria-hidden="true">*</span></label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel" value="{{ old('phone') }}" required class="{{ $field }}" placeholder="01XXXXXXXXX">
                    <p class="ui-hint">{{ __('phone.first_help') }}</p>
                    @error('phone') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                @endif
                <label class="mt-3 flex items-start gap-3">
                    <input type="hidden" name="show_phone" value="0">
                    <input type="checkbox" name="show_phone" value="1" @checked(old('show_phone', $user->show_phone)) class="mt-1 size-4 accent-[var(--brand)]">
                    <span class="text-sm">{{ __('card.show_phone') }}<span class="ui-hint block">{{ __('card.show_phone_help') }}</span></span>
                </label>
            </div>

            <div>
                <label for="district" class="ui-lbl">{{ __('account.district') }} <span class="ui-req" aria-hidden="true">*</span></label>
                <select id="district" name="district" required class="{{ $field }}">
                    <option value="">{{ __('account.district_choose') }}</option>
                    @foreach (config('safedeal.districts') as $d)
                        <option value="{{ $d }}" @selected(old('district', $user->district) === $d)>{{ __('districts.'.$d) }}</option>
                    @endforeach
                </select>
                @error('district') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="address" class="ui-lbl">{{ __('account.address') }} <span class="ui-req" aria-hidden="true">*</span></label>
                <textarea id="address" name="address" rows="2" maxlength="300" required class="{{ $field }}">{{ old('address', $user->address) }}</textarea>
                <p class="ui-hint">{{ __('account.address_help') }}</p>
                @error('address') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="whatsapp" class="ui-lbl">{{ __('account.whatsapp') }} <span class="ui-req" aria-hidden="true">*</span></label>
                    <input id="whatsapp" name="whatsapp" type="tel" inputmode="numeric" value="{{ old('whatsapp', $user->whatsapp) }}" required class="{{ $field }}" placeholder="01XXXXXXXXX">
                    @error('whatsapp') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="telegram" class="ui-lbl">{{ __('account.telegram') }} <span class="font-normal text-muted">({{ __('account.optional') }})</span></label>
                    <input id="telegram" name="telegram" type="text" value="{{ old('telegram', $user->telegram) }}" class="{{ $field }}" placeholder="@username">
                    @error('telegram') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="facebook_url" class="ui-lbl">{{ __('account.facebook') }} <span class="font-normal text-muted">({{ __('account.optional') }})</span></label>
                <input id="facebook_url" name="facebook_url" type="url" value="{{ old('facebook_url', $user->facebook_url) }}" class="{{ $field }}" placeholder="https://facebook.com/...">
                @error('facebook_url') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <fieldset class="rounded-2xl border border-line bg-surface shadow-sm p-4">
                <legend class="px-2 font-semibold">{{ __('account.payout_title') }}</legend>
                <p class="text-sm text-muted">{{ __('account.payout_help') }}</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="payout_method" class="ui-lbl">{{ __('account.payout_method') }} <span class="ui-req" aria-hidden="true">*</span></label>
                        <select id="payout_method" name="payout_method" required class="{{ $field }}">
                            <option value="">{{ __('account.choose') }}</option>
                            @foreach (config('safedeal.payout_methods') as $m)
                                <option value="{{ $m }}" @selected(old('payout_method', $user->payout_method) === $m)>{{ __('account.methods.'.$m) }}</option>
                            @endforeach
                        </select>
                        @error('payout_method') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="payout_number" class="ui-lbl">{{ __('account.payout_number') }} <span class="ui-req" aria-hidden="true">*</span></label>
                        <input id="payout_number" name="payout_number" type="tel" inputmode="numeric" value="{{ old('payout_number', $user->payout_number ?? $user->phone) }}" required class="{{ $field }}" placeholder="01XXXXXXXXX">
                        @error('payout_number') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <div>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="rules" value="1" required @checked(old('rules', $user->rules_accepted_at)) class="mt-1 size-4 accent-[var(--brand)]">
                    <span class="text-sm">{{ __('account.rules_accept') }} <span class="ui-req" aria-hidden="true">*</span></span>
                </label>
                @error('rules') <p class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="sd-btn sd-btn-primary">{{ __('account.save') }}</button>
        </form>

        {{-- Password: Google-only accounts set one here, others change theirs --}}
        @php $hasPassword = $user->password !== null; @endphp
        <form method="POST" action="{{ route('profile.password') }}" class="sd-panel space-y-4 lg:col-span-2" novalidate x-data="{ show: false }">
            @csrf
            @method('PUT')
            <div>
                <h2 class="text-lg font-bold">{{ $hasPassword ? __('account.pw_title_change') : __('account.pw_title_set') }}</h2>
                <p class="ui-hint">{{ $hasPassword ? __('account.pw_change_intro') : __('account.pw_set_intro') }}</p>
                @unless ($user->username)
                    <p class="mt-2 rounded-lg bg-accent-soft p-2 text-sm">{{ __('account.pw_needs_username') }}</p>
                @endunless
            </div>
            @if ($hasPassword)
                <div>
                    <label for="current_password" class="ui-lbl">{{ __('account.pw_current') }}</label>
                    <input id="current_password" name="current_password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" required class="{{ $field }}">
                    @error('current_password', 'password') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="grid gap-4">
                <div>
                    <label for="new_password" class="ui-lbl">{{ __('account.new_password') }}</label>
                    <input id="new_password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" required class="{{ $field }}">
                    <p class="ui-hint">{{ __('account.password_help') }}</p>
                    @error('password', 'password') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password_confirmation" class="ui-lbl">{{ __('account.password_confirm') }}</label>
                    <input id="new_password_confirmation" name="password_confirmation" :type="show ? 'text' : 'password'" type="password" autocomplete="new-password" required class="{{ $field }}">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" x-model="show" class="size-4 accent-[var(--brand)]"> {{ __('account.password_show') }}</label>
            <button type="submit" class="sd-btn sd-btn-primary">{{ $hasPassword ? __('account.pw_save_change') : __('account.pw_save_set') }}</button>
        </form>
        </div>
    </div></section>
</x-layouts.app>

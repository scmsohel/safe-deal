@php
    $editing = $deal !== null;
    $field = 'mt-1 block w-full rounded-lg border border-line bg-bg px-3 py-2 text-fg placeholder:text-muted focus:border-brand';
    $role = old('role', 'buyer');
@endphp
<x-layouts.app :title="($editing ? __('room.edit_deal') : __('room.new_deal')).' | '.__('common.site_name')">
    <section class="mx-auto max-w-2xl px-4 py-10">
        <h1 class="text-3xl font-bold">{{ $editing ? __('room.edit_deal') : __('room.new_deal') }}</h1>
        <p class="mt-2 text-muted">{{ __('room.create_intro') }}</p>

        <form method="POST" action="{{ $editing ? route('deals.update', $deal->code) : route('deals.store') }}" class="mt-8 space-y-6" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            @unless ($editing)
                <fieldset>
                    <legend class="font-medium">{{ __('room.my_role') }}</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach (['buyer', 'seller'] as $r)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="role" value="{{ $r }}" @checked($role === $r) class="mt-1 size-4 accent-[var(--brand)]">
                                <span>
                                    <span class="block font-semibold">{{ __('room.i_am_'.$r) }}</span>
                                    <span class="block text-sm text-muted">{{ __('room.i_am_'.$r.'_help') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endunless

            <div>
                <label for="title" class="font-medium">{{ __('room.title') }}</label>
                <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title', $deal?->title) }}" class="{{ $field }}" placeholder="{{ __('room.title_example') }}">
            </div>

            <div>
                <label for="category" class="font-medium">{{ __('room.category') }}</label>
                <select id="category" name="category" required class="{{ $field }}">
                    @foreach (config('safedeal.categories') as $c)
                        <option value="{{ $c }}" @selected(old('category', $deal?->category) === $c)>{{ __('deal.categories.'.$c) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="amount" class="font-medium">{{ __('room.amount') }}</label>
                <input id="amount" name="amount" type="text" inputmode="numeric" required value="{{ old('amount', $deal?->amount) }}" class="{{ $field }}" placeholder="1500">
                <p class="mt-1 text-sm text-muted">{{ __('room.amount_help', ['min' => number_format((int) app(\App\Services\Settings\SettingsService::class)->get('deal_min')), 'max' => number_format(app(\App\Services\Deals\DealService::class)->maxAmountFor(auth()->user()))]) }}</p>
            </div>

            <div>
                <label for="description" class="font-medium">{{ __('room.description') }}</label>
                <textarea id="description" name="description" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('description', $deal?->description) }}</textarea>
            </div>

            <div>
                <label for="terms" class="font-medium">{{ __('room.terms') }}</label>
                <textarea id="terms" name="terms" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('terms', $deal?->terms) }}</textarea>
                <p class="mt-1 text-sm text-muted">{{ __('room.terms_help') }}</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg hover:opacity-90">{{ $editing ? __('room.save_changes') : __('room.create_deal') }}</button>
                <a href="{{ $editing ? route('deals.show', $deal->code) : route('deals.index') }}" class="rounded-lg border border-line px-5 py-3 text-muted hover:text-fg">{{ __('room.back') }}</a>
            </div>
        </form>
    </section>
</x-layouts.app>

@php
    $editing = $deal !== null;
    $field = 'ui-input mt-1';
    $role = old('role', 'buyer');
    $feeBp = (int) round(((float) app(\App\Services\Settings\SettingsService::class)->get('fee_percent')) * 100);
    $feePct = rtrim(rtrim(number_format($feeBp / 100, 2, '.', ''), '0'), '.');
    $feeMin = (int) app(\App\Services\Settings\SettingsService::class)->get('fee_minimum');
@endphp
<x-layouts.app :title="($editing ? __('room.edit_deal') : __('room.new_deal')).' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-5xl px-4 py-10 sd-rise">
        <h1 class="text-3xl font-bold">{{ $editing ? __('room.edit_deal') : __('room.new_deal') }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ __('room.create_intro') }}</p>

        <script>
            // Same rule as SettingsService::feeFor() and Deal::feeBuyerShare(): the server does the real maths, this is only the preview.
            function feeCalc(cfg) {
                return {
                    amount: cfg.amount,
                    payer: cfg.payer,
                    get a() { return parseInt(String(this.amount).replace(/[\s,]/g, '').replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }), 10) || 0; },
                    get valid() { return this.a > 0; },
                    get fee() { return Math.max(Math.floor((this.a * cfg.bp + 5000) / 10000), cfg.min); },
                    get buyerShare() { return this.payer === 'buyer' ? this.fee : (this.payer === 'split' ? Math.floor((this.fee + 1) / 2) : 0); },
                    get feeLabel() { return (cfg.min > 0 && this.fee === cfg.min && Math.floor((this.a * cfg.bp + 5000) / 10000) < cfg.min) ? cfg.feeMinText : cfg.feeText; },
                    get payerLabel() { return cfg.who[this.payer]; },
                    fmt(n) { return n.toLocaleString('en-US'); }
                };
            }
        </script>

        <form method="POST" action="{{ $editing ? route('deals.update', $deal->code) : route('deals.store') }}" class="mt-8 space-y-6" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="ui-create" x-data="feeCalc(@js(['amount' => (string) old('amount', $deal?->amount), 'payer' => old('fee_payer', $deal?->fee_payer ?? 'split'), 'bp' => $feeBp, 'min' => $feeMin, 'feeText' => __('room.calc_fee_pct', ['pct' => $feePct]), 'feeMinText' => __('room.calc_fee_min', ['min' => $feeMin]), 'who' => ['buyer' => __('room.calc_paid_buyer'), 'seller' => __('room.calc_paid_seller'), 'split' => __('room.calc_paid_split')]]))">
            <div class="ui-main">
            @unless ($editing)
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ 1 }}</span>{{ __('room.step_people') }}</h2>
                    <div class="mt-4 space-y-5">
                <fieldset>
                    <legend class="font-medium">{{ __('room.my_role') }}</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach (['buyer', 'seller'] as $r)
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-line bg-surface shadow-sm p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="role" value="{{ $r }}" @checked($role === $r) class="mt-1 size-4 accent-[var(--brand)]">
                                <span>
                                    <span class="block font-semibold">{{ __('room.i_am_'.$r) }}</span>
                                    <span class="block text-sm text-muted">{{ __('room.i_am_'.$r.'_help') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                    </div>
                </div>
            @endunless
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 1 : 2 }}</span>{{ __('room.step_details') }}</h2>
                    <div class="mt-4 space-y-5">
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
                <label for="description" class="font-medium">{{ __('room.description') }}</label>
                <textarea id="description" name="description" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('description', $deal?->description) }}</textarea>
            </div>

                    </div>
                </div>
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 2 : 3 }}</span>{{ __('room.step_money') }}</h2>
                    <div class="mt-4 space-y-5">
            <div>
                <label for="amount" class="font-medium">{{ __('room.amount') }}</label>
                <input id="amount" name="amount" type="text" inputmode="numeric" x-model="amount" required value="{{ old('amount', $deal?->amount) }}" class="{{ $field }}" placeholder="1500">
                <p class="mt-1 text-sm text-muted">{{ __('room.amount_help', ['min' => number_format((int) app(\App\Services\Settings\SettingsService::class)->get('deal_min')), 'max' => number_format(app(\App\Services\Deals\DealService::class)->maxAmountFor(auth()->user()))]) }}</p>
            </div>


            <fieldset>
                <legend class="font-medium">{{ __('room.fee_payer_title') }}</legend>
                <p class="mt-1 text-sm text-muted">{{ __('room.fee_payer_help') }}</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-3">
                    @foreach (['buyer', 'seller', 'split'] as $fp)
                        <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-line bg-surface shadow-sm p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                            <input type="radio" name="fee_payer" value="{{ $fp }}" x-model="payer" class="mt-1 size-4 accent-[var(--brand)]">
                            <span>
                                <span class="block font-semibold">{{ __('room.fee_payer_'.$fp) }}</span>
                                <span class="block text-sm text-muted">{{ __('room.fee_payer_'.$fp.'_text') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

                    </div>
                </div>
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 3 : 4 }}</span>{{ __('room.step_terms') }}</h2>
                    <div class="mt-4 space-y-5">
            <div>
                <label for="terms" class="font-medium">{{ __('room.terms') }}</label>
                <textarea id="terms" name="terms" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('terms', $deal?->terms) }}</textarea>
                <p class="mt-1 text-sm text-muted">{{ __('room.terms_help') }}</p>
            </div>

                    </div>
                </div>
            <div class="ui-btns flex flex-wrap gap-3">
                <button type="submit" class="sd-btn sd-btn-primary">{{ $editing ? __('room.save_changes') : __('room.create_deal') }}</button>
                <a href="{{ $editing ? route('deals.show', $deal->code) : route('deals.index') }}" class="sd-btn sd-btn-ghost">{{ __('room.back') }}</a>
            </div>
            </div>
            <aside class="ui-aside">
            <div class="sd-panel ui-summary" aria-live="polite">
                <p class="font-semibold">{{ __('room.calc_title') }}</p>
                <p x-show="!valid" class="mt-1 text-sm text-muted">{{ __('room.calc_empty') }}</p>
                <dl x-show="valid" x-cloak class="mt-3 grid gap-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('room.calc_amount') }}</dt><dd class="font-semibold" x-text="'৳' + fmt(a)"></dd></div>
                    <div class="flex justify-between gap-3" x-show="fee > 0">
                        <dt class="text-muted"><span x-text="feeLabel"></span> <span class="text-fg">· <span x-text="payerLabel"></span></span></dt>
                        <dd class="font-semibold" x-text="'৳' + fmt(fee)"></dd>
                    </div>
                    <div class="flex justify-between gap-3" x-show="fee === 0"><dt class="text-muted">{{ __('room.calc_fee_free') }}</dt><dd class="font-semibold">৳0</dd></div>
                    <div class="flex justify-between gap-3 pl-3" x-show="fee > 0 && payer === 'split'"><dt class="text-muted">{{ __('room.calc_buyer_share') }}</dt><dd x-text="'৳' + fmt(buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3 pl-3" x-show="fee > 0 && payer === 'split'"><dt class="text-muted">{{ __('room.calc_seller_share') }}</dt><dd x-text="'৳' + fmt(fee - buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2"><dt class="font-semibold">{{ __('room.buyer_pays') }}</dt><dd class="font-bold text-brand" x-text="'৳' + fmt(a + buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="font-semibold">{{ __('room.seller_gets_calc') }}</dt><dd class="font-bold text-brand" x-text="'৳' + fmt(a - (fee - buyerShare))"></dd></div>
                </dl>
            </div>
            </aside>
            </div>
        </form>
    </div></section>
</x-layouts.app>

@php
    $editing = $deal !== null;
    $field = 'ui-input mt-1';
    $role = old('role', 'buyer');
    $feeBp = (int) round(((float) app(\App\Services\Settings\SettingsService::class)->get('fee_percent')) * 100);
    $feePct = rtrim(rtrim(number_format($feeBp / 100, 2, '.', ''), '0'), '.');
    $feeMin = (int) app(\App\Services\Settings\SettingsService::class)->get('fee_minimum');
@endphp
<x-layouts.app :title="($editing ? __('room.edit_deal') : __('room.new_deal')).' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-6xl px-4 py-5 sd-rise">
        <h1 class="text-2xl font-bold tracking-tight">{{ $editing ? __('room.edit_deal') : __('room.new_deal') }}</h1>
        <p class="mt-1 max-w-2xl text-[13.5px] text-muted">{{ __('room.create_intro') }}</p>

        <script>
            // Same rule as SettingsService::feeFor() and Deal::feeBuyerShare(): the server does the real maths, this is only the preview.
            function feeCalc(cfg) {
                return {
                    amount: cfg.amount,
                    payer: cfg.payer,
                    code: cfg.code, off: 0, couponError: '', timer: null,
                    init() {
                        var self = this;
                        this.$watch('code', function () { self.checkCoupon(); });
                        this.$watch('amount', function () { self.checkCoupon(); });
                        this.checkCoupon();
                    },
                    checkCoupon() {
                        var self = this, code = String(this.code || '').trim(), amount = this.a;
                        clearTimeout(this.timer);
                        this.off = 0; this.couponError = '';
                        if (!cfg.checkUrl || !code || amount <= 0) { return; }
                        this.timer = setTimeout(function () {
                            fetch(cfg.checkUrl + '?code=' + encodeURIComponent(code) + '&amount=' + amount, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
                                .then(function (r) { return r.ok ? r.json() : null; })
                                .then(function (j) {
                                    // A late answer for an older code or amount is dropped.
                                    if (j && code === String(self.code).trim() && amount === self.a) { self.off = j.off; self.couponError = j.error || ''; }
                                })
                                .catch(function () {});
                        }, 400);
                    },
                    get net() { return Math.max(this.fee - this.off, 0); },
                    get a() { return parseInt(String(this.amount).replace(/[\s,]/g, '').replace(/[০-৯]/g, function (d) { return '০১২৩৪৫৬৭৮৯'.indexOf(d); }), 10) || 0; },
                    get valid() { return this.a > 0; },
                    get fee() { return Math.max(Math.floor((this.a * cfg.bp + 5000) / 10000), cfg.min); },
                    get buyerShare() { return this.payer === 'buyer' ? this.net : (this.payer === 'split' ? Math.floor((this.net + 1) / 2) : 0); },
                    get feeLabel() { return (cfg.min > 0 && this.fee === cfg.min && Math.floor((this.a * cfg.bp + 5000) / 10000) < cfg.min) ? cfg.feeMinText : cfg.feeText; },
                    get payerLabel() { return cfg.who[this.payer]; },
                    fmt(n) { return n.toLocaleString('en-US'); }
                };
            }
        </script>

        <form method="POST" action="{{ $editing ? route('deals.update', $deal->code) : route('deals.store') }}" class="mt-3 space-y-4" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="ui-create" x-data="feeCalc(@js(['amount' => (string) old('amount', $deal?->amount), 'payer' => old('fee_payer', $deal?->fee_payer ?? 'split'), 'code' => (string) old('coupon'), 'checkUrl' => $editing ? null : route('coupon.check'), 'bp' => $feeBp, 'min' => $feeMin, 'feeText' => __('room.calc_fee_pct', ['pct' => $feePct]), 'feeMinText' => __('room.calc_fee_min', ['min' => $feeMin]), 'who' => ['buyer' => __('room.calc_paid_buyer'), 'seller' => __('room.calc_paid_seller'), 'split' => __('room.calc_paid_split')]]))">
            <div class="ui-main">
            @unless ($editing)
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ 1 }}</span>{{ __('room.step_people') }}</h2>
                    <div class="mt-3 space-y-4">
                <fieldset>
                    <legend class="ui-lbl">{{ __('room.my_role') }}</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach (['buyer', 'seller'] as $r)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="role" value="{{ $r }}" @checked($role === $r) class="mt-1 size-4 accent-[var(--brand)]">
                                <span>
                                    <span class="block font-semibold">{{ __('room.i_am_'.$r) }}</span>
                                    <span class="ui-hint-s">{{ __('room.i_am_'.$r.'_help') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <script>
                    function userPicker(cfg) {
                        return {
                            q: '', results: [], open: false, picked: cfg.picked, idx: -1, timer: null, searched: false,
                            search() {
                                var self = this, q = this.q.trim().replace(/^@/, '');
                                clearTimeout(this.timer);
                                if (q.length < 2) { this.results = []; this.open = false; this.searched = false; return; }
                                this.timer = setTimeout(function () {
                                    fetch(cfg.url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                                        .then(function (r) { return r.ok ? r.json() : null; })
                                        .then(function (j) { if (j) { self.results = j.users; self.idx = -1; self.searched = true; self.open = true; } })
                                        .catch(function () {});
                                }, 250);
                            },
                            pick(u) { this.picked = u; this.open = false; this.q = ''; this.results = []; },
                            clear() { this.picked = null; this.$nextTick(function () { document.getElementById('invitee_q').focus(); }); },
                            move(d) {
                                if (!this.results.length) { return; }
                                this.open = true;
                                this.idx = (this.idx + d + this.results.length) % this.results.length;
                            },
                            choose() { if (this.idx >= 0 && this.results[this.idx]) { this.pick(this.results[this.idx]); } },
                            meta(u) {
                                return cfg.dealsDone.replace(':n', u.deals_done);
                            },
                            stars(u) { return u.rating !== null ? u.rating : '—'; }
                        
                        };
                    }
                </script>

                <div x-data="userPicker(@js(['url' => route('users.search'), 'picked' => $picked, 'dealsDone' => __('room.deals_done', ['n' => ':n']), 'newUser' => __('room.new_user')]))" class="relative"
                     @click.outside="open = false">
                    <label for="invitee_q" class="ui-lbl">{{ __('room.invitee_label') }}</label>
                    <input type="hidden" name="invitee" :value="picked ? picked.username : ''">

                    {{-- Chosen person --}}
                    <div x-show="picked" x-cloak class="ui-usercard mt-1">
                        <span class="ui-ucico" aria-hidden="true"><x-sd-icon name="user" :size="22" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="ui-ucname">
                                <span x-text="picked && picked.name"></span>
                                <span x-show="picked && picked.admin"><x-verified-badge admin :size="16" /></span><span class="ui-seal" x-show="!(picked && picked.admin)" :class="picked && picked.verified ? 'is-on' : ''" :title="picked && picked.verified ? @js(__('room.verified')) : @js(__('room.unverified'))"><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path class="ui-seal-shape" d="M12 1.5l2.4 1.7 2.9-.2 1.2 2.7 2.6 1.3-.2 2.9L22.5 12l-1.6 2.4.2 2.9-2.6 1.3-1.2 2.7-2.9-.2L12 22.5l-2.4-1.7-2.9.2-1.2-2.7-2.6-1.3.2-2.9L1.5 12l1.6-2.4-.2-2.9 2.6-1.3 1.2-2.7 2.9.2z"/><path d="M8 12.2l2.7 2.7 5.5-5.5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <span class="ui-ucsub"><span x-text="picked ? '@' + picked.username : ''"></span> · <span x-text="picked ? meta(picked) : ''"></span></span>
                        </span>
                        <a class="shrink-0 text-sm text-brand underline" target="_blank" :href="picked ? @js(url('/u')) + '/' + picked.username : '#'">{{ __('card.view_profile') }}</a>
                        <span class="ui-ucstar"><span aria-hidden="true">★</span> <span x-text="picked ? stars(picked) : ''"></span></span>
                        <button type="button" @click="clear()" class="sd-btn sd-btn-ghost sd-btn-sm shrink-0">{{ __('room.change') }}</button>
                    </div>

                    {{-- Search box --}}
                    <div x-show="!picked">
                        <input id="invitee_q" type="text" x-model="q" @input="search()" autocomplete="off" role="combobox" aria-autocomplete="list"
                               :aria-expanded="open" aria-controls="invitee_list" placeholder="{{ __('room.invitee_placeholder') }}"
                               @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="if (open && idx >= 0) { choose(); }" @keydown.escape="open = false"
                               class="{{ $field }}">
                        <ul id="invitee_list" role="listbox" x-show="open" x-cloak class="absolute inset-x-0 z-30 mt-1 max-h-80 overflow-y-auto rounded-2xl border border-line bg-surface shadow-lg">
                            <template x-for="(u, i) in results" :key="u.username">
                                <li role="option" :aria-selected="i === idx" @mousedown.prevent="pick(u)" @mouseenter="idx = i" class="p-1.5">
                                    <div class="ui-usercard" :class="i === idx ? 'is-active' : ''">
                                        <span class="ui-ucico" aria-hidden="true"><x-sd-icon name="user" :size="22" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="ui-ucname">
                                                <span x-text="u.name"></span>
                                                <span x-show="u.admin"><x-verified-badge admin :size="16" /></span><span class="ui-seal" x-show="!(u.admin)" :class="u.verified ? 'is-on' : ''" :title="u.verified ? @js(__('room.verified')) : @js(__('room.unverified'))"><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path class="ui-seal-shape" d="M12 1.5l2.4 1.7 2.9-.2 1.2 2.7 2.6 1.3-.2 2.9L22.5 12l-1.6 2.4.2 2.9-2.6 1.3-1.2 2.7-2.9-.2L12 22.5l-2.4-1.7-2.9.2-1.2-2.7-2.6-1.3.2-2.9L1.5 12l1.6-2.4-.2-2.9 2.6-1.3 1.2-2.7 2.9.2z"/><path d="M8 12.2l2.7 2.7 5.5-5.5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                            </span>
                                            <span class="ui-ucsub"><span x-text="'@' + u.username"></span> · <span x-text="meta(u)"></span></span>
                                        </span>
                                        <span class="ui-ucstar"><span aria-hidden="true">★</span> <span x-text="stars(u)"></span></span>
                                    </div>
                                </li>
                            </template>
                            <li x-show="searched && results.length === 0" class="px-3 py-3 text-sm text-muted">{{ __('room.invitee_none') }}</li>
                        </ul>
                    </div>
                    <p class="ui-hint">{{ __('room.invitee_help') }}</p>
                </div>
                    </div>
                </div>
            @endunless
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 1 : 2 }}</span>{{ __('room.step_details') }}</h2>
                    <div class="mt-3 space-y-4">
            <div class="grid gap-4 sm:grid-cols-[2fr_1fr]">
            <div>
                <label for="title" class="ui-lbl">{{ __('room.title') }}</label>
                <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title', $deal?->title) }}" class="{{ $field }}" placeholder="{{ __('room.title_example') }}">
            </div>

            <div>
                <label for="category" class="ui-lbl">{{ __('room.category') }}</label>
                <select id="category" name="category" required class="{{ $field }}">
                    @foreach (config('safedeal.categories') as $c)
                        <option value="{{ $c }}" @selected(old('category', $deal?->category) === $c)>{{ __('deal.categories.'.$c) }}</option>
                    @endforeach
                </select>
            </div>

            </div>
            <div>
                <label for="description" class="ui-lbl">{{ __('room.description') }}</label>
                <textarea id="description" name="description" rows="3" maxlength="3000" required class="{{ $field }}">{{ old('description', $deal?->description) }}</textarea>
            </div>

                    </div>
                </div>
            </div>
            {{-- Second column on computers: money, terms and the buttons --}}
            <div class="ui-main">
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 2 : 3 }}</span>{{ __('room.step_money') }}</h2>
                    <div class="mt-3 space-y-4">
            <div>
                <label for="amount" class="ui-lbl">{{ __('room.amount') }}</label>
                <input id="amount" name="amount" type="text" inputmode="numeric" x-model="amount" required value="{{ old('amount', $deal?->amount) }}" class="{{ $field }}" placeholder="1500">
                <p class="ui-hint">{{ __('room.amount_help', ['min' => number_format((int) app(\App\Services\Settings\SettingsService::class)->get('deal_min')), 'max' => number_format(app(\App\Services\Deals\DealService::class)->maxAmountFor(auth()->user()))]) }}</p>
            </div>


            @unless ($editing)
                <div>
                    <label for="coupon" class="ui-lbl">{{ __('room.coupon') }}</label>
                    <input id="coupon" name="coupon" type="text" maxlength="40" x-model="code" value="{{ old('coupon') }}" autocomplete="off" autocapitalize="characters" class="{{ $field }}" placeholder="{{ __('room.coupon_ph') }}">
                    <p class="ui-hint">{{ __('room.coupon_help') }}</p>
                    <p x-show="off > 0" x-cloak role="status" class="mt-1 text-sm font-semibold text-brand">✓ {{ __('room.coupon_ok') }} <span x-text="'-৳' + fmt(off)"></span></p>
                    <p x-show="couponError" x-cloak role="alert" class="mt-1 text-sm font-semibold" style="color: #dc2626" x-text="couponError"></p>
                </div>
            @endunless

            <fieldset>
                <legend class="ui-lbl">{{ __('room.fee_payer_title') }}</legend>
                <p class="ui-hint">{{ __('room.fee_payer_help') }}</p>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach (['buyer', 'seller', 'split'] as $fp)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                            <input type="radio" name="fee_payer" value="{{ $fp }}" x-model="payer" class="mt-1 size-4 accent-[var(--brand)]">
                            <span>
                                <span class="block font-semibold">{{ __('room.fee_payer_'.$fp) }}</span>
                                <span class="ui-hint-s">{{ __('room.fee_payer_'.$fp.'_text') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="ui-summary" aria-live="polite">
                <p class="font-semibold">{{ __('room.calc_title') }}</p>
                <p x-show="!valid" class="mt-1 text-sm text-muted">{{ __('room.calc_empty') }}</p>
                <dl x-show="valid" x-cloak class="mt-3 grid gap-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ __('room.calc_amount') }}</dt><dd class="font-semibold" x-text="'৳' + fmt(a)"></dd></div>
                    <div class="flex justify-between gap-3" x-show="fee > 0">
                        <dt class="text-muted"><span x-text="feeLabel"></span> <span class="text-fg">· <span x-text="payerLabel"></span></span></dt>
                        <dd class="font-semibold" x-text="'৳' + fmt(fee)"></dd>
                    </div>
                    <div class="flex justify-between gap-3 text-brand" x-show="off > 0"><dt>{{ __('room.coupon_off') }}</dt><dd class="font-semibold" x-text="'-৳' + fmt(off)"></dd></div>
                    <div class="flex justify-between gap-3" x-show="fee === 0"><dt class="text-muted">{{ __('room.calc_fee_free') }}</dt><dd class="font-semibold">৳0</dd></div>
                    <div class="flex justify-between gap-3 pl-3" x-show="fee > 0 && payer === 'split'"><dt class="text-muted">{{ __('room.calc_buyer_share') }}</dt><dd x-text="'৳' + fmt(buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3 pl-3" x-show="fee > 0 && payer === 'split'"><dt class="text-muted">{{ __('room.calc_seller_share') }}</dt><dd x-text="'৳' + fmt(net - buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2"><dt class="font-semibold">{{ __('room.buyer_pays') }}</dt><dd class="font-bold text-brand" x-text="'৳' + fmt(a + buyerShare)"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="font-semibold">{{ __('room.seller_gets_calc') }}</dt><dd class="font-bold text-brand" x-text="'৳' + fmt(a - (net - buyerShare))"></dd></div>
                </dl>
            </div>
                    </div>
                </div>
                <div class="sd-panel ui-card">
                    <h2 class="ui-card-title"><span class="ui-step">{{ $editing ? 3 : 4 }}</span>{{ __('room.step_terms') }}</h2>
                    <div class="mt-3 space-y-4">
            <div>
                <label for="terms" class="ui-lbl">{{ __('room.terms') }}</label>
                <textarea id="terms" name="terms" rows="3" maxlength="3000" required class="{{ $field }}">{{ old('terms', $deal?->terms) }}</textarea>
                <p class="ui-hint">{{ __('room.terms_help') }}</p>
            </div>

                    </div>
                </div>
            <div class="ui-btns flex flex-wrap gap-3">
                <button type="submit" class="sd-btn sd-btn-primary">{{ $editing ? __('room.save_changes') : __('room.create_deal') }}</button>
                <a href="{{ $editing ? route('deals.show', $deal->code) : route('deals.index') }}" class="sd-btn sd-btn-ghost">{{ __('room.back') }}</a>
            </div>
            </div>
            </div>
        </form>
    </div></section>
</x-layouts.app>

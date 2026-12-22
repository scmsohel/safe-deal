@php
    // Fills :pay, :deliver, :check and :fixes into lists of texts (done here so it does not depend on how nested lang arrays are handled).
    $fill = function (array $items, array $vars): array {
        $rep = [];
        foreach ($vars as $key => $value) {
            $rep[':'.$key] = (string) $value;
        }

        return array_map(fn ($item) => array_map(fn ($text) => strtr($text, $rep), $item), $items);
    };
    $vars = ['pay' => $limits['pay'], 'deliver' => $limits['deliver'], 'check' => $limits['check'], 'fixes' => $limits['fixes']];
    $feeText = $calc['basis_points'] === 0 && $calc['minimum'] === 0
        ? __('home.faq_fee_free')
        : __('home.faq_fee_paid', ['pct' => rtrim(rtrim(number_format($calc['basis_points'] / 100, 2, '.', ''), '0'), '.'), 'min' => $calc['minimum']]);
    $startAmount = min(max(1500, $calc['deal_min']), $calc['deal_max']);
    $trustIcons = ['doc', 'lock', 'clock', 'scale'];
    $useIcons = ['pen', 'code', 'tool', 'phone', 'box'];
    $safetyIcons = ['lock', 'users', 'clock', 'repeat', 'scale', 'doc'];
    $contactIcons = ['telegram' => 'chat', 'whatsapp' => 'phone', 'facebook' => 'users'];
    $contactNames = ['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook'];
@endphp
<x-layouts.app>
    {{-- 1. Hero --}}
    <section class="sd-hero">
        <div class="sd-wrap sd-hero-grid">
            <div>
                <span class="sd-badge">{{ __('home.hero_badge') }}</span>
                <h1 class="sd-h1">{{ __('home.hero_title_a') }} <em>{{ __('home.hero_title_b') }}</em></h1>
                <p class="sd-sub">{{ __('home.hero_text') }}</p>
                <div class="sd-cta">
                    @auth
                        <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-primary">{{ __('home.hero_cta_deal') }} <span aria-hidden="true">→</span></a>
                    @else
                        <a href="{{ route('register') }}" class="sd-btn sd-btn-primary">{{ __('home.hero_cta_start') }} <span aria-hidden="true">→</span></a>
                    @endauth
                    <a href="#how" class="sd-btn sd-btn-ghost">{{ __('home.hero_cta_how') }}</a>
                </div>
                <ul class="sd-pills" style="list-style: none; margin-bottom: 0;">
                    @foreach (__('home.hero_pills') as $pill)
                        <li class="sd-pill"><x-sd-icon name="ok" :size="14" />{{ $pill }}</li>
                    @endforeach
                </ul>
                <p class="sd-paylist">{{ __('home.pay_via') }}: <b>bKash</b> · <b>Nagad</b> · <b>Rocket</b></p>
            </div>

            <div>
                <div class="sd-stage" role="img" aria-label="{{ __('home.mock_note') }}">
                    <div class="sd-float sd-f1"><span class="sd-coin-s">৳</span><span>{{ __('home.float_held') }}<b>৳1,500</b></span></div>
                    <div class="sd-float sd-f2"><x-sd-icon name="shield" :size="18" style="color: var(--brand)" /><span>{{ __('home.float_step') }}</span></div>

                    <div class="sd-browser">
                        <div class="sd-dots"><i></i><i></i><i></i></div>
                        <div class="sd-bbody">
                            <div class="sd-mock-head"><span>{{ __('home.mock_title') }}</span><span class="sd-chip">{{ __('home.mock_status') }}</span></div>
                            <ol class="sd-track">
                                <li data-n="1" class="on"></li><li data-n="2" class="on"></li><li data-n="3" class="on"></li><li data-n="4" class="on now"></li><li data-n="5"></li><li data-n="6"></li>
                            </ol>
                            <div class="sd-turn"><span>{{ __('home.mock_turn') }}</span><span>{{ __('home.mock_hint') }}</span></div>
                            <div class="sd-bubble">{{ __('home.mock_msg') }}</div>
                            <div class="sd-mock-btn">{{ __('home.mock_btn') }}</div>
                        </div>
                    </div>

                    <div class="sd-phone" aria-hidden="true">
                        <div class="sd-phone-h">{{ __('home.phone_title') }}</div>
                        <div class="sd-phone-b">
                            <span class="sd-muted">{{ __('home.phone_to') }}</span>
                            <b>01XXXXXXXXX</b>
                            <strong>৳1,500</strong>
                            <span class="box">{{ __('home.phone_trx') }} …</span>
                        </div>
                    </div>
                </div>
                <p class="sd-note">{{ __('home.mock_note') }}</p>
            </div>
        </div>
    </section>

    {{-- 2. Trust strip --}}
    <div class="sd-wrap">
        <div class="sd-trust" data-reveal>
            @foreach (__('home.trust') as $i => $label)
                <div class="sd-card"><span class="sd-ico"><x-sd-icon :name="$trustIcons[$i]" /></span>{{ $label }}</div>
            @endforeach
        </div>
    </div>

    {{-- 3. Counters: real numbers only; a counter that is 0 is not shown --}}
    @if (count($counters) > 0)
        <div class="sd-wrap">
            <div class="sd-band" data-reveal>
                <div class="sd-counters">
                    @foreach ($counters as $c)
                        <div class="sd-counter">
                            <div class="sd-num" data-count="{{ $c['value'] }}">{{ number_format($c['value']) }}</div>
                            <p>{{ __('home.counter_'.$c['key']) }}</p>
                        </div>
                    @endforeach
                </div>
                <p>{{ __('home.counter_note') }}</p>
            </div>
        </div>
    @endif

    {{-- 4. Problem and solution --}}
    <section class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.problem_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.problem_title') }}</h2>
            </div>
            <div class="sd-two" data-reveal>
                <div class="sd-card sd-bad">
                    <h3 class="sd-h3">{{ __('home.bad_title') }}</h3>
                    <ul class="sd-list">@foreach (__('home.bad') as $line)<li>{{ $line }}</li>@endforeach</ul>
                </div>
                <div class="sd-card sd-good">
                    <h3 class="sd-h3">{{ __('home.good_title') }}</h3>
                    <ul class="sd-list">@foreach (__('home.good') as $line)<li>{{ $line }}</li>@endforeach</ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. How it works (click a step; it also moves on by itself unless the visitor wants less motion) --}}
    <section id="how" class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.how_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.how_title') }}</h2>
                <p class="sd-lead">{{ __('home.how_hint') }}</p>
            </div>
            <div class="sd-how" data-reveal
                 x-data="{ i: 0, auto: true, t: null,
                    init() { if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { this.auto = false; return; }
                             this.t = setInterval(() => { if (this.auto) { this.i = (this.i + 1) % 4; } }, 6500); },
                    pick(n) { this.i = n; this.auto = false; } }"
                 @mouseenter="auto = false">
                <div class="sd-steps" role="tablist">
                    @foreach ($fill(__('home.steps'), $vars) as $n => $step)
                        <button type="button" role="tab" class="sd-step" :aria-selected="i === {{ $n }}" @click="pick({{ $n }})">
                            <span class="sd-step-n">{{ $n + 1 }}</span>
                            <span><b>{{ $step['title'] }}</b><span class="t">{{ $step['text'] }}</span></span>
                        </button>
                    @endforeach
                </div>

                <div class="sd-browser" aria-hidden="true">
                    <div class="sd-dots"><i></i><i></i><i></i></div>
                    <div class="sd-screen" x-show="i === 0" x-transition.opacity.duration.300ms>
                        <span class="sd-screen-title">{{ __('home.scr_new') }}</span>
                        <div class="sd-field"><span>{{ __('home.scr_product') }}</span><b>{{ __('home.scr_product_v') }}</b></div>
                        <div class="sd-field"><span>{{ __('home.scr_terms') }}</span><b>{{ __('home.scr_terms_v') }}</b></div>
                        <div class="sd-field"><span>{{ __('home.scr_price') }}</span><b>৳1,500</b></div>
                        <div class="sd-mock-btn">{{ __('home.scr_open') }}</div>
                    </div>
                    <div class="sd-screen" x-show="i === 1" x-cloak x-transition.opacity.duration.300ms>
                        <span class="sd-screen-title">{{ __('home.scr_pay_title') }}</span>
                        <div class="sd-field"><span>{{ __('home.scr_pay_to') }}</span><b>01XXXXXXXXX</b></div>
                        <div class="sd-field"><span>{{ __('home.scr_price') }}</span><b>৳1,500</b></div>
                        <div class="sd-field"><span>{{ __('home.scr_trx') }}</span><b>…</b></div>
                        <div class="sd-mock-btn">{{ __('home.scr_trx_btn') }}</div>
                    </div>
                    <div class="sd-screen" x-show="i === 2" x-cloak x-transition.opacity.duration.300ms>
                        <span class="sd-screen-title">{{ __('home.scr_deliver_title') }}</span>
                        <div class="sd-field"><span>{{ __('home.mock_title') }}</span><b>{{ __('home.scr_deliver_file') }}</b></div>
                        <div class="sd-row2">
                            <div class="sd-mock-btn alt">{{ __('home.scr_fix') }}</div>
                            <div class="sd-mock-btn">{{ __('home.scr_ok') }}</div>
                        </div>
                    </div>
                    <div class="sd-screen" x-show="i === 3" x-cloak x-transition.opacity.duration.300ms style="justify-items: center; text-align: center;">
                        <span class="sd-tick"><x-sd-icon name="ok" :size="28" /></span>
                        <span class="sd-screen-title">{{ __('home.scr_done_title') }}</span>
                        <p class="sd-muted sd-small">{{ __('home.scr_done_text') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. Money journey --}}
    <section class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.journey_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.journey_title') }}</h2>
            </div>
            <div class="sd-card" data-reveal>
                <div class="sd-journey">
                    <span class="sd-coin" aria-hidden="true">৳</span>
                    <div class="sd-node"><i><x-sd-icon name="user" :size="26" /></i><b>{{ __('home.journey_buyer') }}</b><span>{{ __('home.journey_buyer_t') }}</span></div>
                    <div class="sd-node mid"><i><x-sd-icon name="lock" :size="26" /></i><b>{{ __('home.journey_mid') }}</b><span>{{ __('home.journey_mid_t') }}</span></div>
                    <div class="sd-node"><i><x-sd-icon name="user" :size="26" /></i><b>{{ __('home.journey_seller') }}</b><span>{{ __('home.journey_seller_t') }}</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. What you can trade, and what not --}}
    <section class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.uses_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.uses_title') }}</h2>
            </div>
            <div class="sd-uses" data-reveal>
                @foreach (__('home.uses') as $i => $label)
                    <div class="sd-card sd-lift"><span class="sd-ico"><x-sd-icon :name="$useIcons[$i]" /></span>{{ $label }}</div>
                @endforeach
            </div>
            <div class="sd-ban" data-reveal>
                <h3 class="sd-h3">{{ __('home.banned_title') }}</h3>
                <ul class="sd-list">@foreach (__('home.banned') as $line)<li>{{ $line }}</li>@endforeach</ul>
            </div>
        </div>
    </section>

    {{-- 8. Safety --}}
    <section id="safety" class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.safety_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.safety_title') }}</h2>
            </div>
            <div class="sd-grid3">
                @foreach ($fill(__('home.safety'), $vars) as $i => $item)
                    <div class="sd-card sd-lift" data-reveal style="--d: {{ ($i % 3) * 0.08 }}s">
                        <span class="sd-ico"><x-sd-icon :name="$safetyIcons[$i]" /></span>
                        <h3 class="sd-h3">{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 9. Fee calculator: same rule as the server (basis points, at least the minimum), numbers from admin settings --}}
    <section id="fee" class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.fee_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.fee_title') }}</h2>
            </div>
            <div class="sd-calc-card" data-reveal
                 x-data="{ amount: {{ $startAmount }}, bp: {{ $calc['basis_points'] }}, min: {{ $calc['minimum'] }}, lo: {{ $calc['deal_min'] }}, hi: {{ $calc['deal_max'] }},
                    get a() { return Math.max(0, Math.floor(Number(this.amount) || 0)); },
                    get fee() { return Math.max(Math.floor((this.a * this.bp + 5000) / 10000), this.min); },
                    get gets() { return Math.max(0, this.a - this.fee); },
                    get bad() { return this.a < this.lo || this.a > this.hi; },
                    get pct() { return String(this.bp / 100); },
                    fmt(n) { return n.toLocaleString('en-US'); } }">
                <div class="sd-calc">
                    <div>
                        <label for="fee-amount" class="sd-label">{{ __('home.fee_price') }}</label>
                        <input id="fee-amount" class="sd-input" type="number" inputmode="numeric" min="0" step="1" x-model.number="amount">
                        <p class="sd-warn" x-show="bad" x-cloak>{{ __('home.fee_out_of_range') }}</p>
                    </div>
                    <div class="sd-out" aria-live="polite">
                        <p class="sd-muted sd-small">{{ __('home.fee_gets') }}</p>
                        <p class="big">৳<span x-text="fmt(gets)">{{ number_format($startAmount) }}</span></p>
                        <p class="sd-muted sd-small" x-show="fee === 0" x-cloak>{{ __('home.fee_none') }}</p>
                        <p class="sd-muted sd-small" x-show="fee > 0" x-cloak x-text="@js(__('home.fee_line')).replace(':fee', fmt(fee)).replace(':pct', pct)"></p>
                    </div>
                </div>
                <p class="sd-limits">{{ __('home.fee_limits', ['min' => number_format($calc['deal_min']), 'max' => number_format($calc['deal_max']), 'new' => number_format($calc['new_max'])]) }}</p>
            </div>
        </div>
    </section>

    {{-- 10. Recent deals and reviews: finished deals and visible reviews only, names half hidden --}}
    <section class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.recent_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.recent_title') }}</h2>
                <p class="sd-lead">{{ __('home.recent_text') }}</p>
            </div>
            <div class="sd-two-top" data-reveal>
                <div class="sd-card">
                    <h3 class="sd-h3">{{ __('home.recent_deals') }}</h3>
                    @forelse ($recentDeals as $deal)
                        <div class="sd-item">
                            <span>
                                <b>{{ __('deal.categories.'.$deal['category']) }}</b>
                                <small>{{ $deal['seller'] }} → {{ $deal['buyer'] }} · {{ $deal['date'] }}</small>
                            </span>
                            <span style="text-align: right;">
                                <span class="sd-amount">৳{{ number_format($deal['amount']) }}</span><br>
                                <span class="sd-chip">{{ __('home.recent_done') }}</span>
                            </span>
                        </div>
                    @empty
                        <p class="sd-empty">{{ __('home.empty_deals') }}</p>
                    @endforelse
                </div>
                <div class="sd-card">
                    <h3 class="sd-h3">{{ __('home.recent_reviews') }}</h3>
                    @forelse ($reviews as $review)
                        <div class="sd-item">
                            <span>
                                <span class="sd-stars" aria-label="{{ $review['stars'] }} / 5">{{ str_repeat('★', $review['stars']) }}{{ str_repeat('☆', 5 - $review['stars']) }}</span><br>
                                {{ $review['comment'] }}
                                <small>{{ $review['who'] }} · {{ __('home.recent_verified') }}</small>
                            </span>
                        </div>
                    @empty
                        <p class="sd-empty">{{ __('home.empty_reviews') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    {{-- 11. FAQ --}}
    <section id="faq" class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.faq_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.faq_title') }}</h2>
            </div>
            <div class="sd-card sd-faq" data-reveal>
                @foreach ($fill(__('home.faq'), $vars + ['fee' => $feeText]) as $item)
                    <details>
                        <summary>{{ $item['q'] }}</summary>
                        <p>{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 12. Contact: only links the admin has filled in --}}
    @if (count($contacts) > 0)
        <section class="sd-sec">
            <div class="sd-wrap">
                <div class="sd-head" data-reveal>
                    <span class="sd-kicker">{{ __('home.contact_kicker') }}</span>
                    <h2 class="sd-h2">{{ __('home.contact_title') }}</h2>
                </div>
                <div class="sd-contact" data-reveal>
                    @foreach ($contacts as $name => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="sd-card sd-lift">
                            <span class="sd-ico"><x-sd-icon :name="$contactIcons[$name]" /></span>
                            <h3 class="sd-h3">{{ $contactNames[$name] }}</h3>
                            <span class="go">{{ __('home.contact_open') }} →</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 13. Closing call to action --}}
    <div class="sd-wrap">
        <div class="sd-cta-band" data-reveal>
            <h2>{{ __('home.cta_title') }}</h2>
            <p>{{ __('home.cta_text') }}</p>
            @auth
                <a href="{{ route('deals.create') }}" class="sd-btn sd-btn-white">{{ __('home.hero_cta_deal') }} <span aria-hidden="true">→</span></a>
            @else
                <a href="{{ route('register') }}" class="sd-btn sd-btn-white">{{ __('home.cta_btn') }} <span aria-hidden="true">→</span></a>
            @endauth
        </div>
    </div>
</x-layouts.app>

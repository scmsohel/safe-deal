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
    $whoIcons = ['users', 'pen', 'phone', 'user'];
    $stepImages = ['open', 'pay', 'deliver', 'release'];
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
                <h1 class="sd-h1">{{ __('home.hero_title_a') }} <em class="sd-slide"><span>{{ __('home.hero_title_b') }}</span><span>{{ __('home.hero_title_c') }}</span></em></h1>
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
                {{-- Real numbers only, straight from the database. They count up when the page opens (app.js). --}}
                @if (count($counters) > 0)
                    <ul class="sd-stats" data-reveal>
                        @foreach ($counters as $c)
                            <li>
                                <span class="sd-stat-icon"><x-sd-icon :name="['users' => 'users', 'verified' => 'shield', 'deals' => 'handshake'][$c['key']]" :size="20" /></span>
                                <span>
                                    <b data-count="{{ $c['value'] }}">{{ number_format($c['value']) }}</b>
                                    <small>{{ __('home.counter_'.$c['key']) }}</small>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <x-home-image name="hero" :label="__('home.img.hero')" size="1200 x 900" :eager="true" />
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

    {{-- Who it is for --}}
    <section class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.who_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.who_title') }}</h2>
                <p class="sd-lead">{{ __('home.who_text') }}</p>
            </div>
            <x-home-image name="who" :label="__('home.img.who')" size="1600 x 700" ratio="16 / 7" data-reveal />
            <div class="sd-who">
                @foreach (__('home.who') as $i => $item)
                    <div class="sd-card sd-lift" data-reveal>
                        <span class="sd-ico"><x-sd-icon :name="$whoIcons[$i]" /></span>
                        <h3 class="sd-h3">{{ $item['title'] }}</h3>
                        <p>{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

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

    {{-- 5. How it works: one picture and text row for each step --}}
    <section id="how" class="sd-sec">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.how_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.how_title') }}</h2>
                <p class="sd-lead">{{ __('home.how_hint') }}</p>
            </div>
            {{-- Explainer video on YouTube. YouTube is contacted only after the visitor presses play; without JS the link opens YouTube. --}}
            @if ($videoId = config('safedeal.home_video_youtube_id'))
                <figure class="sd-video" data-reveal x-data="{ playing: false,
                    hideCaptions(frame) {
                        let tries = 0;
                        const timer = setInterval(() => {
                            ['captions', 'cc'].forEach((name) => frame.contentWindow?.postMessage(JSON.stringify({ event: 'command', func: 'unloadModule', args: [name] }), 'https://www.youtube-nocookie.com'));
                            if (++tries >= 12) clearInterval(timer);
                        }, 500);
                    } }">
                    <template x-if="playing">
                        <iframe class="sd-video-box" src="https://www.youtube-nocookie.com/embed/{{ $videoId }}?autoplay=1&rel=0&playsinline=1&enablejsapi=1"
                                x-on:load="hideCaptions($el)"
                                title="{{ __('home.video_label') }}" referrerpolicy="strict-origin-when-cross-origin"
                                allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </template>
                    <a class="sd-video-box sd-video-cover" x-show="! playing" @click.prevent="playing = true"
                       href="https://youtu.be/{{ $videoId }}" target="_blank" rel="noopener" aria-label="{{ __('home.video_play') }}">
                        <img src="{{ asset('videos/safe-deal-intro-poster.webp') }}" alt="" loading="lazy">
                        <span class="sd-video-play" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
                    </a>
                    <figcaption class="sd-muted sd-small">{{ __('home.video_note') }}</figcaption>
                </figure>
            @endif
            @foreach ($fill(__('home.steps'), $vars) as $n => $step)
                <div class="sd-show" data-reveal>
                    <x-home-image :name="'step-'.$stepImages[$n]" :label="__('home.img.'.$stepImages[$n])" size="1200 x 900" :ratio="$stepImages[$n] === 'pay' ? '3 / 2' : '4 / 3'" />
                    <div class="sd-show-text">
                        <span class="sd-kicker">{{ __('home.step_word') }} {{ $n + 1 }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                        <ul class="sd-points">
                            @foreach ([$step['a'], $step['b'], $step['c']] as $point)
                                <li><x-sd-icon name="ok" :size="18" />{{ $point }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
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
    @if (count($recentDeals) > 0 || count($reviews) > 0 || $siteReviews['count'] > 0)
    @php
        $icons = ['design' => 'pen', 'software' => 'code', 'service' => 'tool', 'gadget' => 'phone', 'other' => 'box'];
        $took = fn (int $m) => $m < 60
            ? __('home.took_min', ['n' => $m])
            : ($m < 2880 ? __('home.took_hour', ['n' => (int) round($m / 60)]) : __('home.took_day', ['n' => (int) round($m / 1440)]));
    @endphp
    <section class="sd-sec" id="reviews">
        <div class="sd-wrap">
            <div class="sd-head" data-reveal>
                <span class="sd-kicker">{{ __('home.recent_kicker') }}</span>
                <h2 class="sd-h2">{{ __('home.recent_title') }}</h2>
                <p class="sd-lead">{{ __('home.recent_text') }}</p>
            </div>

            <div class="sd-totals" data-reveal>
                <div class="sd-total is-green">
                    <span class="sd-total-ico"><x-sd-icon name="handshake" :size="22" /></span>
                    <span><b>{{ number_format($totals['deals']) }}</b><small>{{ __('home.total_deals') }}</small></span>
                </div>
                <div class="sd-total is-blue">
                    <span class="sd-total-ico"><x-sd-icon name="shield" :size="22" /></span>
                    <span><b>৳{{ number_format($totals['amount']) }}</b><small>{{ __('home.total_amount') }}</small></span>
                </div>
                <div class="sd-total is-amber">
                    <span class="sd-total-ico"><x-sd-icon name="users" :size="22" /></span>
                    <span><b>{{ $totals['ratings'] ? number_format($totals['rating'], 1).' ★' : '—' }}</b><small>{{ __('home.total_rating', ['n' => $totals['ratings']]) }}</small></span>
                </div>
                <div class="sd-total is-violet">
                    <span class="sd-total-ico"><x-sd-icon name="star" :size="22" /></span>
                    <span><b>{{ $siteReviews['count'] ? number_format($siteReviews['average'], 1).' ★' : '—' }}</b><small>{{ __('home.total_site', ['n' => $siteReviews['count']]) }}</small></span>
                </div>
            </div>

            <div class="sd-two-top" data-reveal>
                <div class="sd-card">
                    <h3 class="sd-h3 sd-cardhead"><x-sd-icon name="handshake" /> {{ __('home.recent_deals') }}</h3>
                    @forelse ($recentDeals as $deal)
                        <div class="sd-rdeal">
                            <span class="sd-rdeal-ico is-{{ $deal['category'] }}"><x-sd-icon :name="$icons[$deal['category']] ?? 'box'" :size="22" /></span>
                            <span class="sd-rdeal-main">
                                <b>{{ __('deal.categories.'.$deal['category']) }}</b>
                                <small><em>{{ __('home.seller') }}</em> {{ $deal['seller'] }} → <em>{{ __('home.buyer') }}</em> {{ $deal['buyer'] }}</small>
                                <small><x-sd-icon name="clock" :size="13" /> {{ $deal['date'] }} · {{ $took($deal['minutes']) }}</small>
                            </span>
                            <span class="sd-rdeal-side">
                                <span class="sd-rdeal-amount">৳{{ number_format($deal['amount']) }}</span>
                                <span class="sd-chip sd-chip-ok"><x-sd-icon name="check" :size="13" /> {{ __('home.recent_done') }}</span>
                            </span>
                        </div>
                    @empty
                        <p class="sd-empty">{{ __('home.empty_deals') }}</p>
                    @endforelse
                </div>
                <div class="sd-card">
                    <h3 class="sd-h3 sd-cardhead"><x-sd-icon name="chat" /> {{ __('home.recent_reviews') }}</h3>
                    @forelse ($reviews as $review)
                        <div class="sd-rev">
                            <div class="sd-rev-top">
                                <span class="sd-avatar">{{ mb_strtoupper(mb_substr($review['who'], 0, 1)) }}</span>
                                <span class="sd-rev-who">
                                    <b>{{ $review['who'] }}</b>
                                    <small>{{ __('home.'.$review['role']) }} · {{ $review['date'] }}</small>
                                </span>
                                <span class="sd-score"><x-stars :value="$review['stars']" /> <b>{{ number_format($review['stars'], 1) }}</b></span>
                            </div>
                            <p class="sd-quote">“{{ $review['comment'] }}”</p>
                            <span class="sd-rev-deal"><x-sd-icon name="check" :size="13" /> {{ __('home.recent_verified') }} · {{ __('deal.categories.'.$review['category']) }} · ৳{{ number_format($review['amount']) }}</span>
                        </div>
                    @empty
                        <p class="sd-empty">{{ __('home.empty_reviews') }}</p>
                    @endforelse
                </div>
            </div>

            <div class="sd-site" data-reveal>
                <div class="sd-site-score">
                    <h3 class="sd-h3">{{ __('home.site_title') }}</h3>
                    @if ($siteReviews['count'])
                        <p class="sd-site-big">{{ number_format($siteReviews['average'], 1) }}<span>/5</span></p>
                        <x-stars :value="$siteReviews['average']" class="sd-site-stars" />
                        <p class="sd-muted sd-small">{{ __('home.site_count', ['n' => $siteReviews['count']]) }}</p>
                        <div class="sd-rbars">
                            @foreach ($siteReviews['bars'] as $star => $n)
                                <div class="sd-rbar">
                                    <span>{{ $star }} ★</span>
                                    <i><i style="width: {{ round($n * 100 / $siteReviews['count']) }}%"></i></i>
                                    <span>{{ $n }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="sd-site-big">—</p>
                        <p class="sd-muted sd-small">{{ __('home.site_none') }}</p>
                    @endif
                    <p class="sd-site-how">{{ __('home.site_how') }}</p>
                </div>
                <div class="sd-site-list">
                    @forelse ($siteReviews['items'] as $review)
                        <div class="sd-site-item">
                            <x-stars :value="$review['stars']" />
                            <p>“{{ $review['comment'] }}”</p>
                            <div class="sd-rev-top">
                                <span class="sd-avatar">{{ mb_strtoupper(mb_substr($review['who'], 0, 1)) }}</span>
                                <span class="sd-rev-who"><b>{{ $review['who'] }}</b><small>{{ $review['date'] }}</small></span>
                            </div>
                        </div>
                    @empty
                        <p class="sd-empty">{{ __('home.site_empty') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>

    @endif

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

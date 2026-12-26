@php
    /*
     * Help bot: a round button at the bottom right that opens a small chat with ready answers (no AI, no API key).
     * The answers are in the help language files; times and fees come from the admin settings, never typed into the text.
     * It is not shown on a deal page, where the deal chat uses the same corner.
     */
    $settings = app(\App\Services\Settings\SettingsService::class);
    $pct = (float) $settings->get('fee_percent');
    $fee = $pct <= 0 && (int) $settings->get('fee_minimum') <= 0
        ? __('help.fee_free')
        : __('help.fee_paid', ['pct' => rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.'), 'min' => (int) $settings->get('fee_minimum')]);
    $fill = [
        ':fee' => $fee,
        ':pay' => (int) $settings->get('pay_hours'),
        ':deliver' => (int) $settings->get('deliver_hours'),
        ':check' => (int) $settings->get('check_hours'),
        ':fixes' => (int) $settings->get('max_revisions'),
    ];
    $items = collect(trans('help.items'))->map(fn ($i) => [
        'q' => $i['q'],
        'a' => strtr($i['a'], $fill),
        'k' => $i['keys'],
    ])->values()->all();
    $names = ['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook'];
    $contacts = collect(app(\App\Services\Public\HomeData::class)->contacts())->map(fn ($url, $n) => ['name' => $names[$n], 'url' => $url])->values()->all();
@endphp
<div class="sd-help" x-data="helpBot(@js(['items' => $items, 'contacts' => $contacts, 'notFound' => __('help.not_found'), 'contactLabel' => __('help.contact_label')]))" x-cloak @keydown.escape.window="open = false">
    <section class="sd-help-panel" x-show="open" x-transition.opacity.duration.150ms id="sd-help-panel" aria-label="{{ __('help.name') }}">
        <header class="sd-help-head">
            <span class="sd-help-avatar"><x-sd-icon name="spark" :size="22" /></span>
            <div class="sd-help-title">
                <strong>{{ __('help.name') }}</strong>
                <span><i class="sd-help-dot"></i>{{ __('help.status') }}</span>
            </div>
            <button type="button" class="sd-help-x" @click="open = false" aria-label="{{ __('help.close') }}">&times;</button>
        </header>

        <div class="sd-help-body" x-ref="list">
            <div class="sd-help-bubble is-bot">
                <p>{{ __('help.greeting') }}</p>
                <p>{{ __('help.greeting_2') }}</p>
            </div>
            <template x-for="(m, i) in log" :key="i">
                <div class="sd-help-bubble" :class="m.me ? 'is-me' : 'is-bot'">
                    <p x-text="m.text" style="white-space: pre-line"></p>
                    <div class="sd-help-links" x-show="m.links && m.links.length">
                        <span x-text="contactLabel"></span>
                        <template x-for="c in (m.links || [])" :key="c.url"><a :href="c.url" target="_blank" rel="noopener noreferrer" x-text="c.name"></a></template>
                    </div>
                </div>
            </template>
            <div class="sd-help-chips" :class="log.length ? 'is-row' : ''">
                <template x-for="(it, i) in items" :key="i">
                    <button type="button" x-show="i !== lastIndex" @click="ask(it.q, i)" x-text="it.q"></button>
                </template>
            </div>
        </div>

        <form class="sd-help-form" @submit.prevent="send()">
            <input type="text" x-model="text" maxlength="200" placeholder="{{ __('help.placeholder') }}" aria-label="{{ __('help.placeholder') }}" autocomplete="off" x-ref="box">
            <button type="submit" :disabled="!text.trim()" aria-label="{{ __('help.send') }}"><x-sd-icon name="send" :size="18" /></button>
        </form>
    </section>

    <button type="button" class="sd-help-fab" @click="toggle()" :aria-expanded="open" aria-controls="sd-help-panel" aria-label="{{ __('help.open') }}">
        <x-sd-icon name="spark" :size="26" />
        <span class="sd-help-ai">AI</span>
    </button>
</div>

<script>
    function helpBot(cfg) {
        return {
            open: false, text: '', log: [], items: cfg.items, contacts: cfg.contacts, contactLabel: cfg.contactLabel, lastIndex: -1,
            toggle() {
                this.open = !this.open;
                if (this.open) {
                    var self = this, fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
                    // The keyboard opens by itself on a phone and would cover the answers, so focus only with a mouse.
                    this.$nextTick(function () { if (fine) { self.$refs.box.focus(); } });
                }
            },
            norm(t) { return String(t).toLowerCase().replace(/[\u200c\u200d]/g, ''); },
            ask(q, index) {
                this.log.push({ me: true, text: q });
                this.reply(this.items[index].a);
                this.lastIndex = index;
            },
            send() {
                var q = this.text.trim();
                if (!q) { return; }
                this.text = '';
                this.log.push({ me: true, text: q });
                var n = this.norm(q), best = -1, score = 0;
                for (var i = 0; i < this.items.length; i++) {
                    var s = 0;
                    for (var k = 0; k < this.items[i].k.length; k++) {
                        if (n.indexOf(this.norm(this.items[i].k[k])) !== -1) { s++; }
                    }
                    if (s > score) { score = s; best = i; }
                }
                if (best >= 0) {
                    this.reply(this.items[best].a);
                    this.lastIndex = best;
                } else {
                    this.reply(cfg.notFound, this.contacts);
                    this.lastIndex = -1;
                }
            },
            reply(text, links) {
                var self = this;
                this.log.push({ me: false, text: text, links: links || [] });
                this.$nextTick(function () { self.$refs.list.scrollTop = self.$refs.list.scrollHeight; });
            },
        };
    }
</script>

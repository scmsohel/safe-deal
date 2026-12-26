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
@endphp
<div class="sd-help" x-data="helpBot(@js(['items' => $items, 'notFound' => __('help.not_found'), 'send' => route('support.send'), 'poll' => route('support.poll'), 'liveStart' => __('help.live_start'), 'liveEnded' => __('help.live_ended'), 'idleMs' => \App\Services\Support\SupportChatService::IDLE_SECONDS * 1000, 'failed' => __('help.sending_failed'), 'agent' => __('help.agent'), 'status' => __('help.status'), 'liveStatus' => __('help.live_status'), 'ph' => __('help.placeholder'), 'livePh' => __('help.live_placeholder'), 'csrf' => csrf_token(), 'uid' => auth()->id()]))" x-cloak @keydown.escape.window="open = false">
    <section class="sd-help-panel" x-show="open" x-transition.opacity.duration.150ms id="sd-help-panel" aria-label="{{ __('help.name') }}">
        <header class="sd-help-head">
            <span class="sd-help-avatar"><x-sd-icon name="spark" :size="22" /></span>
            <div class="sd-help-title">
                <strong>{{ __('help.name') }}</strong>
                <span><i class="sd-help-dot"></i><span x-text="live ? cfg.liveStatus : cfg.status"></span></span>
            </div>
            <button type="button" class="sd-help-x" @click="open = false" aria-label="{{ __('help.close') }}">&times;</button>
        </header>

        <div class="sd-help-body" x-ref="list">
            <div class="sd-help-bubble is-bot">
                <p>{{ __('help.greeting') }}</p>
                <p>{{ __('help.greeting_2') }}</p>
            </div>
            {{-- The quick questions stay up here, under the greeting. They do not follow the conversation down. --}}
            <div class="sd-help-chips">
                <template x-for="(it, i) in items" :key="i">
                    <button type="button" @click="ask(it.q, i)" x-text="it.q"></button>
                </template>
            </div>
            <template x-for="(m, i) in log" :key="i">
                <div class="sd-help-bubble" :class="m.me ? 'is-me' : 'is-bot'">
                    <small class="sd-help-who" x-show="m.agent" x-text="cfg.agent"></small>
                    <p x-text="m.text" style="white-space: pre-line"></p>
                    <button type="button" class="sd-help-live" x-show="m.offerLive" @click="goLive()">{{ __('help.live_btn') }}</button>
                </div>
            </template>
            <p class="sd-help-err" x-show="error" x-text="error"></p>
        </div>

        <form class="sd-help-form" @submit.prevent="send()">
            <input type="text" x-model="text" maxlength="500" :placeholder="live ? cfg.livePh : cfg.ph" :aria-label="live ? cfg.livePh : cfg.ph" autocomplete="off" x-ref="box">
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
        var KEY = 'sd-support-token';
        // What is on screen (bot answers too), kept for this browser tab so a refresh does not wipe it.
        var SAVED = 'sd-help-chat-' + (cfg.uid || 'guest');
        function load() { try { return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } }
        function save(t) { try { localStorage.setItem(KEY, t); } catch (e) {} }
        return {
            cfg: cfg, open: false, text: '', log: [], items: cfg.items, live: false, token: load(), after: 0, timer: null, busy: false, error: '', resumed: false, last: 0, idle: 0, idleTimer: null,
            init() {
                var self = this, old = null;
                try { old = JSON.parse(sessionStorage.getItem(SAVED) || 'null'); } catch (e) {}
                if (old && old.log && old.log.length) {
                    this.log = old.log;
                    this.after = old.after || 0;
                    this.resumed = true;
                    if (old.live && Date.now() - old.last < cfg.idleMs) { this.live = true; this.touch(Date.now() - old.last); }
                }
                this.$watch('log', function () { self.keep(); });
                this.$watch('live', function () { self.keep(); });
            },
            keep() {
                try { sessionStorage.setItem(SAVED, JSON.stringify({ log: this.log.slice(-60), after: this.after, live: this.live, last: this.last })); } catch (e) {}
            },
            toggle() {
                this.open = !this.open;
                if (this.open) {
                    var self = this, fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
                    // The keyboard opens by itself on a phone and would cover the answers, so focus only with a mouse.
                    this.$nextTick(function () { if (fine) { self.$refs.box.focus(); } });
                    this.resume();
                    this.schedule();
                    this.down();
                } else { clearTimeout(this.timer); }
            },
            norm(t) { return String(t).toLowerCase().replace(/[\u200c\u200d]/g, ''); },
            ask(q, index) {
                this.log.push({ me: true, text: q });
                this.reply(this.items[index].a);
            },
            send() {
                var q = this.text.trim();
                if (!q || this.busy) { return; }
                // A sleeping phone can delay the timer, so look at the clock too.
                if (this.live && Date.now() - this.last >= cfg.idleMs) { this.endLive(); }
                if (this.live) { return this.sendLive(q); }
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
                if (best >= 0) { this.reply(this.items[best].a); }
                else { this.reply(cfg.notFound, { offerLive: true }); }
            },
            reply(text, extra) {
                this.log.push(Object.assign({ me: false, text: text }, extra || {}));
                this.down();
            },
            down() {
                var self = this;
                this.$nextTick(function () { var l = self.$refs.list; if (l) { l.scrollTop = l.scrollHeight; } });
            },
            // ---- live chat: the admin answers from Telegram; we ask the server for new messages every 2.5 seconds while the box is open
            goLive() {
                if (!this.live) {
                    this.live = true;
                    this.log.push({ me: false, text: cfg.liveStart, agent: true });
                    this.down();
                    this.touch(0);
                }
                var self = this;
                this.$nextTick(function () { var fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches; if (fine) { self.$refs.box.focus(); } });
                this.schedule();
            },
            // The live chat closes by itself after a quiet time. "ago" is how long it has been quiet already (ms).
            touch(ago) {
                var self = this;
                this.last = Date.now() - ago;
                this.$nextTick(function () { self.keep(); });
                clearTimeout(this.idleTimer);
                this.idleTimer = setTimeout(function () { self.endLive(); }, Math.max(0, cfg.idleMs - ago));
            },
            endLive() {
                clearTimeout(this.idleTimer);
                if (!this.live) { return; }
                this.live = false;
                this.reply(cfg.liveEnded);
                // The footer comes back and makes the list shorter: scroll again after that.
                var self = this;
                setTimeout(function () { self.down(); }, 60);
            },
            sendLive(q) {
                var self = this;
                this.busy = true; this.error = '';
                fetch(cfg.send, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                    body: JSON.stringify({ body: q, token: this.token || null }),
                }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                  .then(function (res) {
                      if (!res.ok) { self.error = (res.j && res.j.error) || (res.j && res.j.message) || cfg.failed; return; }
                      self.text = '';
                      self.token = res.j.token; save(res.j.token);
                      self.after = Math.max(self.after, res.j.id);
                      self.log.push({ me: true, text: q });
                      self.down();
                      self.live = true;
                      self.touch(0);
                      self.schedule();
                  })
                  .catch(function () { self.error = cfg.failed; })
                  .then(function () { self.busy = false; });
            },
            // Open the box on a browser that already has a chat: show what was said, and keep listening.
            resume() {
                if (this.resumed || !this.token) { return; }
                this.resumed = true;
                var self = this;
                this.fetchNew(true).then(function (n) {
                    if (n > 0 && self.idle * 1000 < cfg.idleMs) { self.live = true; self.touch(self.idle * 1000); }
                });
            },
            fetchNew(all) {
                var self = this;
                if (!this.token) { return Promise.resolve(0); }
                return fetch(cfg.poll + '?after=' + (all ? 0 : this.after), { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Support-Token': this.token } })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (j) {
                        if (!j) { return 0; }
                        if (!j.known) { self.token = ''; save(''); return 0; }
                        self.idle = j.idle || 0;
                        var added = 0, answered = false;
                        j.messages.forEach(function (m) {
                            if (m.id <= self.after) { return; }
                            self.after = m.id;
                            // My own words are already on screen when I just sent them; when resuming, show everything.
                            if (m.from === 'visitor' && !all) { return; }
                            self.log.push({ me: m.from === 'visitor', text: m.body, agent: m.from === 'agent' });
                            added++;
                            if (m.from === 'agent') { answered = true; }
                        });
                        // A new answer from the admin keeps (or re-opens) the live chat, so the visitor can reply.
                        if (answered && !all) { self.live = true; self.touch(0); }
                        if (added) { self.down(); }
                        return added;
                    })
                    .catch(function () { return 0; });
            },
            schedule() {
                var self = this;
                clearTimeout(this.timer);
                if (!this.open || !this.token) { return; }
                this.timer = setTimeout(function () { self.fetchNew(false).then(function () { self.schedule(); }); }, document.hidden ? 10000 : 2500);
            },
        };
    }
</script>

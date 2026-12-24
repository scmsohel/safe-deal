@props(['deal', 'messages' => [], 'header' => null, 'readonly' => false])
{{--
    Chat bubble (like a live support widget): a round button at the bottom right, a chat box when clicked.
    It lives outside #live-content, so the page refresh never closes it or clears what is typed.
    New messages arrive instantly through real-time (event "deal-live-push" from auto-refresh), with polling as a safety net.
--}}
<script>
    function dealChat(cfg) {
        return {
            open: false, messages: cfg.messages, last: 0, seen: 0, text: '', sending: false, error: '', timer: null,
            title: cfg.header.title, peers: cfg.header.peers, peerReadId: cfg.header.peer_read_id, peerReadAt: cfg.header.peer_read_at,
            init() {
                this.last = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
                try { this.seen = parseInt(localStorage.getItem(cfg.key) || '0', 10) || 0; } catch (e) {}
                var self = this;
                window.addEventListener('deal-live-push', function () { self.load(); });
                document.addEventListener('visibilitychange', function () { if (!document.hidden) { self.load(); } });
                this.schedule();
            },
            get unread() {
                var s = this.seen;
                return this.messages.filter(function (m) { return !m.mine && m.id > s; }).length;
            },
            // The newest of my messages that the other side has read: "Seen" shows under this one only.
            get seenMineId() {
                var r = this.peerReadId, id = 0;
                this.messages.forEach(function (m) { if (m.mine && m.id <= r && m.id > id) { id = m.id; } });
                return id;
            },
            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.markSeen();
                    this.load();
                    var self = this;
                    // Focus the box only with a mouse. On a phone, focusing opens the keyboard by itself, which covers the chat.
                    var fine = window.matchMedia && window.matchMedia('(pointer: fine)').matches;
                    this.$nextTick(function () { self.scrollDown(); if (fine && self.$refs.box) { self.$refs.box.focus(); } });
                }
            },
            markSeen() {
                this.seen = this.last;
                try { localStorage.setItem(cfg.key, String(this.seen)); } catch (e) {}
            },
            scrollDown() {
                var l = this.$refs.list;
                if (l) { l.scrollTop = l.scrollHeight; }
            },
            add(list) {
                var self = this, fresh = list.filter(function (m) { return m.id > self.last; });
                if (!fresh.length) { return; }
                this.messages = this.messages.concat(fresh);
                this.last = fresh[fresh.length - 1].id;
                if (this.open) { this.markSeen(); this.$nextTick(function () { self.scrollDown(); }); }
            },
            schedule() {
                var self = this;
                clearTimeout(this.timer);
                // With real-time on, this is only a safety net.
                var wait = window.safedealLiveOn ? 30000 : (this.open ? 3000 : 8000);
                this.timer = setTimeout(function () { self.load().then(function () { self.schedule(); }); }, wait);
            },
            load() {
                if (document.hidden) { return Promise.resolve(); }
                var self = this;
                return fetch(cfg.list + '?after=' + this.last + (this.open ? '&read=1' : ''), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (j) {
                        if (!j || !j.messages) { return; }
                        self.title = j.title; self.peers = j.peers; self.peerReadId = j.peer_read_id; self.peerReadAt = j.peer_read_at;
                        self.add(j.messages);
                    })
                    .catch(function () {});
            },
            send() {
                var body = this.text.trim();
                if (!body || this.sending) { return; }
                var self = this, token = document.querySelector('meta[name="csrf-token"]');
                this.sending = true; this.error = '';
                fetch(cfg.send, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
                    body: JSON.stringify({ body: body })
                })
                    .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
                    .then(function (res) {
                        if (res.ok && res.j.message) { self.text = ''; self.add([res.j.message]); self.markSeen(); self.$nextTick(function () { self.scrollDown(); }); }
                        else { self.error = (res.j && res.j.error) || cfg.failed; }
                    })
                    .catch(function () { self.error = cfg.failed; })
                    .then(function () { self.sending = false; });
            }
        };
    }
</script>

<div x-data="dealChat(@js(['messages' => $messages, 'list' => route('deals.messages', $deal->code), 'send' => route('deals.messages.send', $deal->code), 'key' => 'chat-seen-'.$deal->code, 'failed' => __('room.chat_error'), 'header' => $header]))"
     @keydown.escape.window="open = false"
     class="fixed z-40 flex flex-col items-end gap-3"
     style="bottom: max(1rem, env(safe-area-inset-bottom, 0px)); right: max(1rem, env(safe-area-inset-right, 0px));">

    {{-- The box: small and simple. On a phone it is a little sheet at the bottom right, not the whole screen. --}}
    <section x-show="open" x-cloak x-transition.opacity.duration.150ms id="deal-chat-panel" role="dialog" aria-label="{{ __('room.chat') }}"
             class="flex h-[min(28rem,calc(100dvh-8rem))] w-[min(21rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-xl">
        <header class="flex items-center gap-3 border-b border-line px-3 py-2.5">
            <template x-for="p in peers.slice(0, 1)" :key="p.username">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <div class="relative shrink-0">
                        <span class="grid size-9 place-items-center rounded-full bg-brand-soft text-sm font-semibold text-brand" x-text="p.initial" aria-hidden="true"></span>
                        <span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full ring-2 ring-surface" :class="p.online ? 'bg-emerald-500' : 'bg-zinc-400'" aria-hidden="true"></span>
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold leading-tight" x-text="p.name"></p>
                        <p class="truncate text-[11px] leading-tight" :class="p.online ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted'" x-text="p.status"></p>
                    </div>
                </div>
            </template>
            <p x-show="peers.length === 0" class="min-w-0 flex-1 truncate text-sm text-muted">{{ __('room.chat_waiting') }}</p>
            <button type="button" @click="open = false" aria-label="{{ __('room.chat_close') }}" class="grid size-8 shrink-0 place-items-center rounded-full text-muted hover:bg-brand-soft">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>

        {{-- Which deal this chat is about: bold, with a small document icon, so it reads as a label. --}}
        <p class="flex items-center gap-1.5 border-b border-line bg-brand-soft px-3 py-1.5 text-xs font-semibold text-brand">
            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>
            <span class="truncate" x-text="title"></span>
        </p>

        <div x-ref="list" class="flex-1 space-y-1.5 overflow-y-auto bg-bg px-3 py-3" aria-live="polite">
            <p class="mb-2 rounded-lg bg-accent-soft px-2.5 py-1.5 text-center text-[11px] leading-snug">{{ __('room.chat_warning') }}</p>
            <p x-show="messages.length === 0" class="py-6 text-center text-sm text-muted">{{ __('room.chat_empty') }}</p>
            <template x-for="m in messages" :key="m.id">
                <div class="flex flex-col" :class="m.mine ? 'items-end' : 'items-start'">
                    <p class="max-w-[85%] whitespace-pre-line break-words rounded-2xl px-3 py-1.5 text-sm"
                       :class="m.mine ? 'rounded-br-md bg-brand text-brand-fg' : 'rounded-bl-md border border-line bg-surface'" x-text="m.body"></p>
                    <p class="mt-0.5 px-1 text-[10px] text-muted"><span x-text="m.at"></span><span x-show="m.id === seenMineId" x-cloak> &#183; &#10003;&#10003; {{ __('room.msg_seen') }}<span x-show="peerReadAt" x-text="' ' + peerReadAt"></span></span></p>
                </div>
            </template>
        </div>

        @unless ($readonly)
            <form @submit.prevent="send()" class="border-t border-line bg-surface p-2.5">
                <p x-show="error" x-text="error" role="alert" class="mb-1.5 px-1 text-xs text-red-700 dark:text-red-300"></p>
                <div class="flex items-end gap-2">
                    <label for="chat_box" class="sr-only">{{ __('room.chat_placeholder') }}</label>
                    <textarea id="chat_box" x-ref="box" x-model="text" rows="1" maxlength="2000" placeholder="{{ __('room.chat_placeholder') }}"
                              @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); send(); }"
                              class="max-h-24 min-h-9 flex-1 resize-none rounded-full border border-line bg-bg px-3.5 py-2 text-sm text-fg placeholder:text-muted focus:border-brand"></textarea>
                    <button type="submit" :disabled="sending || !text.trim()" aria-label="{{ __('room.send') }}" title="{{ __('room.send') }}"
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-brand text-brand-fg disabled:opacity-40">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    </button>
                </div>
            </form>
        @endunless
    </section>

    {{-- The round button: a soft squircle with a chat icon, a ring when there is something new. --}}
    <button type="button" @click="toggle()" :aria-expanded="open" aria-controls="deal-chat-panel"
            class="relative grid size-14 place-items-center rounded-[1.1rem] bg-brand text-brand-fg shadow-lg ring-4 ring-brand/15 transition hover:-translate-y-0.5 hover:shadow-xl motion-reduce:transition-none"
            :class="unread > 0 && !open ? 'ring-brand/40' : ''"
            aria-label="{{ __('room.chat') }}">
        <svg x-show="!open" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.900 20A9 9 0 104 16.100L2 22z"/><path d="M8 12h.01M12 12h.01M16 12h.01" stroke-width="2.6"/></svg>
        <svg x-show="open" x-cloak class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        <span x-show="unread > 0 && !open" x-cloak x-text="unread > 9 ? '9+' : unread"
              class="absolute -right-1.5 -top-1.5 grid min-w-5 place-items-center rounded-full bg-rose-500 px-1 text-xs font-bold text-white ring-2 ring-surface" aria-label="{{ __('room.chat_unread') }}"></span>
        <span x-show="!open && peers.some(function (p) { return p.online; })" x-cloak class="absolute -bottom-0.5 -right-0.5 size-3.5 rounded-full bg-emerald-500 ring-2 ring-surface" aria-hidden="true"></span>
    </button>
</div>

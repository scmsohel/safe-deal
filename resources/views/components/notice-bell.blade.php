@php($items = app(\App\Services\Notices\NoticeService::class)->items(auth()->user()))
<div class="sd-bellwrap" x-data="noticeBell(@js($items), @js(route('notices.list')), @js(auth()->id()), @js(route('notices.clear')), @js(csrf_token()), @js(route('notices.popped')))" @click.outside="close()" @keydown.escape="close()">
    <button type="button" class="sd-iconbtn" @click="toggle()" :aria-expanded="shown" aria-label="{{ __('notice.bell') }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.700 21a2 2 0 01-3.400 0"/></svg>
        <span class="sd-belldot" x-show="unread" x-cloak></span>
    </button>

    <div class="sd-bellpop" x-show="shown" x-cloak x-transition.opacity>
        <p class="sd-bellhead">{{ __('notice.title') }}</p>
        <div class="sd-belllist">
            <template x-for="it in items" :key="it.key">
                <div class="sd-bellitem" :class="{ 'is-maint': it.kind === 'maintenance', 'is-deal': it.url, 'is-new': isNew(it) }">
                    <button type="button" class="sd-bellrow" @click="openItem(it)" :aria-expanded="openKey === it.key">
                        <span class="sd-bellt">
                            <strong><span class="sd-itemdot" x-show="isNew(it)" aria-label="{{ __('notice.new') }}"></span><span x-text="it.title"></span></strong>
                            <small x-show="it.date" x-text="it.date"></small>
                        </span>
                        <span class="sd-bellp" x-show="openKey !== it.key" x-text="it.body.replace(/\s+/g, ' ').slice(0, 70)"></span>
                    </button>
                    <div class="sd-bellfull" x-show="openKey === it.key" x-cloak>
                        <template x-if="!it.updates"><span x-text="it.body"></span></template>
                        <template x-if="it.updates">
                            <ul class="sd-bellups">
                                <template x-for="(u, n) in it.updates" :key="n">
                                    <li><span x-text="u.title"></span><small x-text="u.date"></small></li>
                                </template>
                            </ul>
                        </template>
                        <template x-if="it.url"><a :href="it.url" class="sd-btn sd-btn-primary sd-btn-sm mt-2">{{ __('notice.open') }}</a></template>
                    </div>
                </div>
            </template>
            <p class="sd-bellempty" x-show="items.length === 0">{{ __('notice.empty') }}</p>
        </div>
        <div class="sd-bellfoot" x-show="items.some(function (i) { return i.url; })" x-cloak>
            <button type="button" class="sd-bellclear" @click="clearAll()" :disabled="clearing">{{ __('notice.clear') }}</button>
        </div>
    </div>

    {{-- A new invitation or deal news pops up by itself. Moved to <body>: the header would trap a fixed box. --}}
    <template x-teleport="body">
        <div class="sd-toasts" x-show="pop" x-cloak>
            <div class="sd-toast sd-pop" role="alert">
                <span class="sd-toast-mark" aria-hidden="true">!</span>
                <div class="min-w-0 flex-1">
                    <strong x-text="pop?.title"></strong>
                    <span class="block break-words text-sm" x-text="pop?.body"></span>
                    <a :href="pop?.url" class="sd-btn sd-btn-primary sd-btn-sm mt-2">{{ __('notice.open') }}</a>
                </div>
                <button type="button" @click="pop = null" aria-label="{{ __('common.close') }}">×</button>
            </div>
        </div>
    </template>
</div>

@once
    <script>
        // The bell: remembers which notices this browser has seen (red dot only for new ones),
        // closes every message when the list is closed, and asks the server for news every 10 seconds
        // (at once when real-time is running). News about the member's own deals also pops up, one time each.
        function noticeBell(first, url, userId, clearUrl, token, poppedUrl) {
            var store = 'notices-seen';
            var seen = [];
            try { seen = JSON.parse(localStorage.getItem(store) || '[]'); } catch (e) {}
            var popped = [];
            try { popped = JSON.parse(localStorage.getItem('notices-popped') || '[]'); } catch (e) {}
            var keys = function (list) { return list.map(function (i) { return i.key; }); };
            // Boxes the member has opened: the others keep their red dot.
            var read = [];
            try { read = JSON.parse(localStorage.getItem('notices-read') || '[]'); } catch (e) {}
            return {
                items: first,
                read: read,
                shown: false,
                pop: null,
                clearing: false,
                openKey: null,
                unread: keys(first).some(function (k) { return seen.indexOf(k) === -1; }),
                init: function () {
                    var self = this;
                    setInterval(function () { if (!document.hidden) { self.refresh(); } }, 10000);
                    this.announce(this.items);
                    if (userId && window.safedealLive) {
                        window.safedealLive(['user.' + userId], function () { self.refresh(); }).catch(function () {});
                    }
                    document.addEventListener('visibilitychange', function () { if (!document.hidden) { self.refresh(); } });
                },
                refresh: function () {
                    var self = this;
                    fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (list) {
                            if (!Array.isArray(list)) { return; }
                            self.items = list;
                            self.announce(list);
                            if (self.shown) { self.markSeen(); }
                            else if (keys(list).some(function (k) { return seen.indexOf(k) === -1; })) { self.unread = true; }
                            else { self.unread = false; }
                        })
                        .catch(function () {});
                },
                announce: function (list) {
                    var fresh = list.filter(function (i) { return i.url && !i.popped && popped.indexOf(i.key) === -1 && seen.indexOf(i.key) === -1; });
                    if (!fresh.length) { return; }
                    popped = popped.concat(keys(fresh)).slice(-60);
                    try { localStorage.setItem('notices-popped', JSON.stringify(popped)); } catch (e) {}
                    // Remember it on the account too: a cleared browser or another phone must not show it again.
                    fetch(poppedUrl, { method: 'POST', keepalive: true, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ keys: keys(fresh) }) }).catch(function () {});
                    // Already looking at that deal: nothing to announce.
                    var other = fresh.filter(function (i) { return new URL(i.url, location.href).pathname !== location.pathname; });
                    if (other.length) { this.pop = other[0]; }
                },
                clearAll: function () {
                    var self = this;
                    this.clearing = true;
                    fetch(clearUrl, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (list) {
                            if (!Array.isArray(list)) { return; }
                            self.items = list;
                            self.openKey = null;
                            self.pop = null;
                            self.markSeen();
                        })
                        .catch(function () {})
                        .finally(function () { self.clearing = false; });
                },
                isNew: function (it) { return this.read.indexOf(it.key) === -1; },
                openItem: function (it) {
                    this.openKey = this.openKey === it.key ? null : it.key;
                    if (this.isNew(it)) {
                        this.read = this.read.concat(it.key).slice(-100);
                        try { localStorage.setItem('notices-read', JSON.stringify(this.read)); } catch (e) {}
                    }
                },
                markSeen: function () {
                    seen = keys(this.items);
                    this.unread = false;
                    try { localStorage.setItem(store, JSON.stringify(seen)); } catch (e) {}
                },
                toggle: function () {
                    this.shown = !this.shown;
                    this.openKey = null;
                    if (this.shown) { this.pop = null; this.markSeen(); this.refresh(); }
                },
                close: function () { this.shown = false; this.openKey = null; }
            };
        }
    </script>
@endonce

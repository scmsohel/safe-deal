@php($items = app(\App\Services\Notices\NoticeService::class)->items())
<div class="sd-bellwrap" x-data="noticeBell(@js($items), @js(route('notices.list')))" @click.outside="close()" @keydown.escape="close()">
    <button type="button" class="sd-iconbtn" @click="toggle()" :aria-expanded="shown" aria-label="{{ __('notice.bell') }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.700 21a2 2 0 01-3.400 0"/></svg>
        <span class="sd-belldot" x-show="unread" x-cloak></span>
    </button>

    <div class="sd-bellpop" x-show="shown" x-cloak x-transition.opacity>
        <p class="sd-bellhead">{{ __('notice.title') }}</p>
        <div class="sd-belllist">
            <template x-for="it in items" :key="it.key">
                <div class="sd-bellitem" :class="it.kind === 'maintenance' ? 'is-maint' : ''">
                    <button type="button" class="sd-bellrow" @click="openKey = (openKey === it.key ? null : it.key)" :aria-expanded="openKey === it.key">
                        <span class="sd-bellt">
                            <strong x-text="it.title"></strong>
                            <small x-show="it.date" x-text="it.date"></small>
                        </span>
                        <span class="sd-bellp" x-show="openKey !== it.key" x-text="it.body.replace(/\s+/g, ' ').slice(0, 70)"></span>
                    </button>
                    <div class="sd-bellfull" x-show="openKey === it.key" x-cloak x-text="it.body"></div>
                </div>
            </template>
            <p class="sd-bellempty" x-show="items.length === 0">{{ __('notice.empty') }}</p>
        </div>
    </div>
</div>

@once
    <script>
        // The bell: remembers which notices this browser has seen (red dot only for new ones),
        // closes every message when the list is closed, and asks the server for news every 20 seconds.
        function noticeBell(first, url) {
            var store = 'notices-seen';
            var seen = [];
            try { seen = JSON.parse(localStorage.getItem(store) || '[]'); } catch (e) {}
            var keys = function (list) { return list.map(function (i) { return i.key; }); };
            return {
                items: first,
                shown: false,
                openKey: null,
                unread: keys(first).some(function (k) { return seen.indexOf(k) === -1; }),
                init: function () {
                    var self = this;
                    setInterval(function () { if (!document.hidden) { self.refresh(); } }, 20000);
                    document.addEventListener('visibilitychange', function () { if (!document.hidden) { self.refresh(); } });
                },
                refresh: function () {
                    var self = this;
                    fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (list) {
                            if (!Array.isArray(list)) { return; }
                            self.items = list;
                            if (self.shown) { self.markSeen(); }
                            else if (keys(list).some(function (k) { return seen.indexOf(k) === -1; })) { self.unread = true; }
                            else { self.unread = false; }
                        })
                        .catch(function () {});
                },
                markSeen: function () {
                    seen = keys(this.items);
                    this.unread = false;
                    try { localStorage.setItem(store, JSON.stringify(seen)); } catch (e) {}
                },
                toggle: function () {
                    this.shown = !this.shown;
                    this.openKey = null;
                    if (this.shown) { this.markSeen(); this.refresh(); }
                },
                close: function () { this.shown = false; this.openKey = null; }
            };
        }
    </script>
@endonce

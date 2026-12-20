@props(['url', 'version' => '', 'channels' => []])
{{--
    Keeps the page up to date.
    1. Real-time: if Reverb is running, the server pushes "something changed" and we fetch the new content.
    2. Safety net: we also ask the server (a tiny version check) every 30 seconds, or every 4 seconds when real-time is not available.
    When the version changes we replace only #live-content, no full reload. If the user is typing, a bar is shown instead so nothing is lost.
--}}
<button type="button" id="live-bar" hidden onclick="location.reload()"
        class="fixed inset-x-4 top-20 z-50 mx-auto max-w-md rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-brand-fg shadow-lg">
    {{ __('room.new_update') }}
</button>
<script>
    (function () {
        var url = @js($url), channels = @js($channels), last = @js($version) || null;
        var every = 4000, dirty = false, timer = null, busy = false, bar = document.getElementById('live-bar');
        document.addEventListener('input', function () { dirty = true; });

        function editing() {
            var a = document.activeElement;
            return !!a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && a.type !== 'button' && a.type !== 'submit' && !a.readOnly;
        }

        // Fetch the same page again and replace only the content area. Falls back to a normal reload.
        function swap() {
            fetch(location.href, { headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
                .then(function (html) {
                    var next = new DOMParser().parseFromString(html, 'text/html').getElementById('live-content');
                    var now = document.getElementById('live-content');
                    if (!next || !now) { return Promise.reject(); }
                    if (dirty || editing()) { bar.hidden = false; return; }
                    now.innerHTML = next.innerHTML;
                })
                .catch(function () { location.reload(); });
        }

        function check() {
            if (document.hidden || busy) { return Promise.resolve(); }
            busy = true;
            return fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) {
                    if (!j || !j.v) { return; }
                    if (last === null) { last = j.v; return; }
                    if (j.v !== last) {
                        last = j.v;
                        if (dirty || editing()) { bar.hidden = false; } else { swap(); }
                    }
                })
                .catch(function () {})
                .then(function () { busy = false; });
        }

        function loop() { timer = setTimeout(function () { check().then(loop); }, every); }
        loop();
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });

        // Real-time. The script bundle runs before DOMContentLoaded, so window.safedealLive exists by then.
        var pushTimer = null;
        function onPush() {
            clearTimeout(pushTimer);
            pushTimer = setTimeout(function () {
                check();
                // Tell the chat bubble too, it listens for this.
                window.dispatchEvent(new CustomEvent('deal-live-push'));
            }, 250);
        }
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.safedealLive || !channels.length) { return; }
            window.safedealLive(channels, onPush).then(function (ok) {
                if (ok) { window.safedealLiveOn = true; every = 30000; check(); }
            }).catch(function () {});
        });
    })();
</script>

@props(['url', 'every' => 4000])
{{-- Asks the server every few seconds whether the page changed. If it did and the user is not typing, swap the content in place (no page reload). If that fails, reload. Otherwise show a bar so typed text is never lost. --}}
<button type="button" id="live-bar" hidden onclick="location.reload()"
        class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-md rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-brand-fg shadow-lg">
    {{ __('room.new_update') }}
</button>
<script>
    (function () {
        var url = @js($url), every = {{ (int) $every }}, last = null, dirty = false, bar = document.getElementById('live-bar');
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
            if (document.hidden) { return; }
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) {
                    if (!j || !j.v) { return; }
                    if (last === null) { last = j.v; return; }
                    if (j.v !== last) {
                        last = j.v;
                        if (dirty || editing()) { bar.hidden = false; } else { swap(); }
                    }
                })
                .catch(function () {});
        }

        setInterval(check, every);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
        check();
    })();
</script>

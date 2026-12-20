@props(['url', 'every' => 8000])
{{-- Asks the server every few seconds whether the page changed. If it did and the user is not typing, reload. Otherwise show a bar so typed text is never lost. --}}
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

        function check() {
            if (document.hidden) { return; }
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (j) {
                    if (!j || !j.v) { return; }
                    if (last === null) { last = j.v; return; }
                    if (j.v !== last) {
                        last = j.v;
                        if (dirty || editing()) { bar.hidden = false; } else { location.reload(); }
                    }
                })
                .catch(function () {});
        }

        setInterval(check, every);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) { check(); } });
        check();
    })();
</script>

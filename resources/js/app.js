// Real-time (Laravel Reverb). Loaded only on pages that call it, so other pages stay light.
// The server tells us that something changed (no private data in the message); the page then asks for the new content.
// Without Reverb the page keeps updating by polling, see resources/views/components/auto-refresh.blade.php.
window.safedealLive = async function (channels, onChange) {
    const meta = document.querySelector('meta[name="reverb-key"]');
    if (!meta || !meta.content) {
        return false;
    }

    const [{ default: Echo }, { default: Pusher }] = await Promise.all([import('laravel-echo'), import('pusher-js')]);
    window.Pusher = Pusher;

    // Host and port come from the address bar, so the same code works on any domain and behind any proxy.
    const secure = window.location.protocol === 'https:';
    const echo = new Echo({
        broadcaster: 'reverb',
        key: meta.content,
        wsHost: window.location.hostname,
        wsPort: window.location.port || 80,
        wssPort: window.location.port || 443,
        forceTLS: secure,
        enabledTransports: ['ws', 'wss'],
    });

    channels.forEach((name) => echo.private(name).listen('.deal.updated', onChange));

    return true;
};

// Calm motion on the public pages: blocks fade in when they scroll into view, and counters count up once.
// Without this script nothing is hidden (the CSS only hides [data-reveal] when <html> has the class "js").
// People who ask for reduced motion get everything at once, with no counting.
(function () {
    function start() {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var items = document.querySelectorAll('[data-reveal]');

        function countUp(el) {
            var to = parseInt(el.getAttribute('data-count'), 10);
            if (reduce || !isFinite(to) || to < 2) { return; }
            var t0 = null;
            function tick(t) {
                if (t0 === null) { t0 = t; }
                var k = Math.min(1, (t - t0) / 1100);
                el.textContent = Math.round(to * (1 - Math.pow(1 - k, 3))).toLocaleString('en-US');
                if (k < 1) { requestAnimationFrame(tick); }
            }
            el.textContent = '0';
            requestAnimationFrame(tick);
        }

        function show(el) {
            el.classList.add('in');
            el.querySelectorAll('[data-count]').forEach(countUp);
        }

        if (reduce || !('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('in'); });
            return;
        }

        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { show(e.target); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        items.forEach(function (el) { io.observe(el); });
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();

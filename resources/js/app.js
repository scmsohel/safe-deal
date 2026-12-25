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
    // One socket per page, shared by the bell and the deal pages.
    const echo = window.safedealEcho ??= new Echo({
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
            if (reduce || !isFinite(to) || to < 1) { return; }
            var t0 = null;
            function tick(t) {
                if (t0 === null) { t0 = t; }
                var k = Math.min(1, (t - t0) / 1600);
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

// Header menu: mark the section that is on screen (home page only; other pages have no such sections).
(function () {
    function start() {
        var links = Array.prototype.slice.call(document.querySelectorAll('.sd-nav a[href*="#"], .sd-menu a[href*="#"]'));
        var pairs = links.map(function (a) {
            return { a: a, section: document.getElementById(a.getAttribute('href').split('#')[1]) };
        }).filter(function (p) { return p.section; });
        if (!pairs.length) { return; }

        var waiting = false;

        function mark() {
            waiting = false;
            // The current section is the lowest one whose top has passed the upper part of the screen.
            var line = window.innerHeight * 0.35;
            var current = null;
            var best = -Infinity;
            pairs.forEach(function (p) {
                var top = p.section.getBoundingClientRect().top;
                if (top <= line && top > best) { best = top; current = p.section; }
            });
            pairs.forEach(function (p) {
                var on = p.section === current;
                p.a.classList.toggle('is-current', on);
                if (on) { p.a.setAttribute('aria-current', 'true'); } else { p.a.removeAttribute('aria-current'); }
            });
        }

        function queue() {
            if (!waiting) { waiting = true; window.requestAnimationFrame(mark); }
        }

        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue);
        mark();
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();

// Profile card as a picture. Drawn by hand on a canvas, so no extra library is needed.
window.sdSaveCard = function (button) {
    var d = JSON.parse(button.dataset.card);

    function load(src, cross) {
        return new Promise(function (resolve) {
            if (!src) { resolve(null); return; }
            var img = new Image();
            if (cross) { img.crossOrigin = 'anonymous'; img.referrerPolicy = 'no-referrer'; }
            img.onload = function () { resolve(img); };
            img.onerror = function () { resolve(null); };
            img.src = src;
        });
    }

    // Some browsers cannot draw an SVG that has no size of its own.
    var qr = d.qr;
    if (qr.indexOf('data:image/svg+xml;base64,') === 0) {
        qr = 'data:image/svg+xml;base64,' + btoa(atob(qr.split(',')[1]).replace('<svg ', '<svg width="300" height="300" '));
    }

    var fonts = document.fonts ? document.fonts.ready : Promise.resolve();

    Promise.all([load(qr), load(d.avatar, true), fonts]).then(function (r) {
        var W = 380, H = 214;
        var canvas = document.createElement('canvas');
        canvas.width = W * 3;
        canvas.height = H * 3;
        var c = canvas.getContext('2d');
        c.scale(3, 3);

        function text(value, x, y, size, weight, color, align, max) {
            c.font = weight + ' ' + size + "px 'Hind Siliguri', sans-serif";
            c.fillStyle = color;
            c.textAlign = align || 'left';
            c.fillText(value, x, y, max);
        }

        c.fillStyle = '#ffffff';
        c.fillRect(0, 0, W, H);

        var band = c.createLinearGradient(0, 0, W, 70);
        band.addColorStop(0, '#0b5c43');
        band.addColorStop(1, '#0a8560');
        c.fillStyle = band;
        c.fillRect(0, 0, W, 68);

        text(d.site, 16, 26, 16, 700, '#ffffff');
        text((d.verified ? '✓ ' : '') + d.seal, W - 16, 26, 13, 700, '#ffffff', 'right');

        c.save();
        c.beginPath();
        c.arc(48, 76, 32, 0, Math.PI * 2);
        c.fillStyle = '#ffffff';
        c.fill();
        c.beginPath();
        c.arc(48, 76, 29, 0, Math.PI * 2);
        c.clip();
        c.fillStyle = '#e3f5ee';
        c.fillRect(19, 47, 58, 58);
        if (r[1]) {
            c.drawImage(r[1], 19, 47, 58, 58);
        } else {
            text(d.initial, 48, 85, 26, 700, '#07805a', 'center');
        }
        c.restore();

        text(d.name, 92, 94, 17, 700, '#0f172a', 'left', 188);
        text(d.handle, 92, 113, 12.5, 500, '#526277', 'left', 188);
        if (d.phone) {
            // Telephone handset, the same shape as on the page.
            c.save();
            c.translate(92, 122);
            c.scale(13 / 24, 13 / 24);
            c.strokeStyle = '#07805a';
            c.lineWidth = 2.2;
            c.lineJoin = 'round';
            c.stroke(new Path2D('M5 4h4l2 5-2.5 1.500a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z'));
            c.restore();
            text(d.phone, 110, 134, 14, 700, '#07805a');
        }

        if (r[0]) { c.drawImage(r[0], W - 92, 80, 76, 76); }

        c.fillStyle = '#e3f5ee';
        c.fillRect(0, H - 40, W, 40);
        text(d.done + ' ' + d.orders, 16, H - 15, 13, 700, '#0f172a');
        text('★ ' + d.rating, W / 2, H - 15, 13, 700, '#0f172a', 'center');
        text(d.since, W - 16, H - 15, 12, 500, '#526277', 'right');

        canvas.toBlob(function (blob) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = d.file;
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
        });
    });
};

// The site's own "are you sure?" box instead of the browser's popup.
// Listens on the document, so forms that are swapped in by live updates work too.
(function () {
    var confirmed = null;

    document.addEventListener('submit', function (e) {
        var form = e.target;
        var question = form.getAttribute && form.getAttribute('data-confirm');

        if (!question || form === confirmed) {
            confirmed = null;
            return;
        }

        e.preventDefault();

        var box = document.getElementById('sd-confirm');

        if (!box || !box.showModal) {
            if (window.confirm(question)) {
                confirmed = form;
                form.requestSubmit();
            }
            return;
        }

        document.getElementById('sd-confirm-text').textContent = question;
        box.classList.toggle('is-danger', form.getAttribute('data-tone') === 'danger');
        box.returnValue = '';
        box.onclose = function () {
            if (box.returnValue === 'yes') {
                confirmed = form;
                form.requestSubmit();
            }
        };
        box.showModal();
    });
})();

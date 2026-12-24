{{-- Loading screen with the logo. Shown once when the site is first opened in a tab, not on every page.
     Style and script are inline so it can appear before the CSS and JS files arrive. --}}
<div id="sd-splash" aria-hidden="true">
    <div class="sp-ring"><img src="{{ asset('images/logo.webp') }}" alt="" width="64" height="64"></div>
    <p>{{ __('common.site_name') }}</p>
    <div class="sp-bar"><i></i></div>
</div>
<style>
    #sd-splash { display: none; }
    html.splash #sd-splash {
        position: fixed; inset: 0; z-index: 100; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px;
        background: #f5faf7; color: #0e1a2f; font: 700 22px/1.3 'Plus Jakarta Sans', 'Hind Siliguri', system-ui, sans-serif;
        transition: opacity .25s ease; animation: sp-failsafe 0s linear 4s forwards;
    }
    html.dark.splash #sd-splash { background: #0b1712; color: #eaf5ef; }
    html.splash #sd-splash.is-done { opacity: 0; pointer-events: none; }
    .sp-ring { position: relative; display: grid; place-items: center; width: 112px; height: 112px; }
    .sp-ring::before, .sp-ring::after { content: ''; position: absolute; inset: 0; border-radius: 50%; border: 3px solid rgba(7, 128, 90, .15); }
    .sp-ring::after { border-color: #10a574 transparent transparent transparent; animation: sp-spin .9s linear infinite; }
    .sp-ring img { width: 64px; height: 64px; }
    .sp-bar { width: 160px; height: 4px; overflow: hidden; border-radius: 9px; background: rgba(7, 128, 90, .15); }
    .sp-bar i { display: block; width: 45%; height: 100%; border-radius: 9px; background: #10a574; animation: sp-slide 1.1s ease-in-out infinite; }
    @keyframes sp-spin { to { transform: rotate(360deg); } }
    @keyframes sp-slide { from { transform: translateX(-100%); } to { transform: translateX(230%); } }
    @keyframes sp-failsafe { to { visibility: hidden; } }
    @media (prefers-reduced-motion: reduce) { .sp-ring::after, .sp-bar i { animation: none; } }
</style>
<script>
    (function () {
        var root = document.documentElement;
        if (!root.classList.contains('splash')) { return; }
        var box = document.getElementById('sd-splash'), start = Date.now();
        function done() {
            // Stay at least 0.7s so it does not just flash.
            setTimeout(function () {
                box.classList.add('is-done');
                setTimeout(function () { root.classList.remove('splash'); }, 300);
            }, Math.max(0, 700 - (Date.now() - start)));
        }
        if (document.readyState === 'complete') { done(); } else { window.addEventListener('load', done); }
        setTimeout(done, 2500);
    })();
</script>

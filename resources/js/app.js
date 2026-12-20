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

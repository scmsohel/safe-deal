<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="30">
    <meta name="robots" content="noindex">
    <title>Safe Deal</title>
    {{-- Self-contained on purpose: while the site is being updated the built CSS may be missing. Both languages are shown, since the language setting is not available now. --}}
    <style>
        :root { --bg: #f5faf7; --surface: #fff; --fg: #0e1a2f; --muted: #51607a; --line: #dbe7e0; --brand: #07805a; --soft: #e3f4ec; color-scheme: light; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #0a1511; --surface: #102019; --fg: #e8f1ec; --muted: #9bb0a6; --line: #1f352b; --brand: #3ddc97; --soft: #123226; color-scheme: dark; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; background: var(--bg); color: var(--fg); font: 16px/1.6 system-ui, -apple-system, "Segoe UI", "Noto Sans Bengali", sans-serif; }
        main { width: 100%; max-width: 440px; padding: 32px 24px; text-align: center; background: var(--surface); border: 1px solid var(--line); border-radius: 20px; }
        .logo { width: 56px; height: 56px; border-radius: 14px; }
        .gear { width: 64px; height: 64px; margin: 8px auto 0; color: var(--brand); animation: spin 8s linear infinite; }
        h1 { margin: 12px 0 4px; font-size: 22px; line-height: 1.3; }
        p { margin: 0; color: var(--muted); font-size: 15px; }
        .en { margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--line); }
        .en h2 { margin: 0 0 4px; font-size: 18px; }
        .note { margin-top: 20px; display: inline-block; padding: 6px 14px; border-radius: 999px; background: var(--soft); color: var(--brand); font-size: 13px; font-weight: 600; }
        @keyframes spin { to { transform: rotate(360deg); } }
        @media (prefers-reduced-motion: reduce) { .gear { animation: none; } }
    </style>
</head>
<body>
    <main>
        <img class="logo" src="{{ asset('images/logo.webp') }}" alt="Safe Deal" width="56" height="56">
        <svg class="gear" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>
        </svg>
        <h1>ওয়েবসাইটে কাজ চলছে</h1>
        <p>আমরা সাইটটা আরও ভালো করছি। অল্প কিছুক্ষণ পরে আবার আসুন। আপনার চলমান ডিল আর টাকা নিরাপদ আছে।</p>

        <div class="en">
            <h2>We are updating the website</h2>
            <p>Please come back in a few minutes. Your deals and your money are safe.</p>
        </div>

        <span class="note">Safe Deal</span>
    </main>
</body>
</html>

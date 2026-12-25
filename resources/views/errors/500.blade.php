@php
    // Admins see the exact reason. Everybody else sees only a friendly text (an error message can contain private details).
    $isAdmin = false;
    try { $isAdmin = (bool) auth()->user()?->is_admin; } catch (\Throwable $e) {}
    $real = isset($exception) ? ($exception->getPrevious() ?? $exception) : null;
    $reason = $real ? $real->getMessage() : '';
    $hint = null;
    if ($reason !== '' && preg_match('/no such table|Base table or view not found|Unknown column|no such column|Column not found/i', $reason)) {
        $hint = 'db';
    } elseif ($reason !== '' && preg_match('/Vite manifest|manifest\.json/i', $reason)) {
        $hint = 'build';
    }
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Safe Deal</title>
    {{-- Self-contained on purpose: the error may come from the layout or from the built CSS. --}}
    <style>
        :root { --bg: #f5faf7; --surface: #fff; --fg: #0e1a2f; --muted: #51607a; --line: #dbe7e0; --brand: #07805a; --soft: #e3f4ec; --code: #f1f5f3; color-scheme: light; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #0a1511; --surface: #102019; --fg: #e8f1ec; --muted: #9bb0a6; --line: #1f352b; --brand: #3ddc97; --soft: #123226; --code: #0a1511; color-scheme: dark; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 16px; background: var(--bg); color: var(--fg); font: 16px/1.6 system-ui, -apple-system, "Segoe UI", "Noto Sans Bengali", sans-serif; }
        main { width: 100%; max-width: 480px; padding: 28px 22px; text-align: center; background: var(--surface); border: 1px solid var(--line); border-radius: 20px; }
        .logo { width: 52px; height: 52px; border-radius: 14px; }
        h1 { margin: 10px 0 4px; font-size: 21px; line-height: 1.3; }
        p { margin: 0; color: var(--muted); font-size: 15px; }
        .en { margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--line); }
        .en h2 { margin: 0 0 4px; font-size: 17px; }
        .btn { display: inline-block; margin-top: 18px; padding: 10px 20px; border-radius: 12px; background: var(--brand); color: var(--surface); font-weight: 700; text-decoration: none; }
        .admin { margin-top: 20px; padding: 14px; text-align: left; background: var(--soft); border-radius: 14px; font-size: 14px; }
        .admin strong { display: block; margin-bottom: 6px; color: var(--brand); }
        .admin code { display: block; margin-top: 6px; padding: 8px 10px; background: var(--code); border-radius: 8px; font: 12.5px/1.5 ui-monospace, Menlo, Consolas, monospace; overflow-wrap: anywhere; color: var(--fg); }
        .admin .do { margin-top: 8px; color: var(--fg); }
    </style>
</head>
<body>
    <main>
        <img class="logo" src="{{ asset('images/logo.webp') }}" alt="Safe Deal" width="52" height="52">
        <h1>{{ __('errorpage.title', [], 'bn') }}</h1>
        <p>{{ __('errorpage.text', [], 'bn') }}</p>
        <div class="en">
            <h2>{{ __('errorpage.title', [], 'en') }}</h2>
            <p>{{ __('errorpage.text', [], 'en') }}</p>
        </div>
        <a class="btn" href="javascript:location.reload()">{{ __('errorpage.retry', [], 'bn') }} / {{ __('errorpage.retry', [], 'en') }}</a>

        @if ($isAdmin && $real)
            <div class="admin">
                <strong>Admin: {{ __('errorpage.admin_reason', [], 'bn') }}</strong>
                {{ class_basename($real) }}
                <code>{{ \Illuminate\Support\Str::limit($reason, 400) }}</code>
                <code>{{ str_replace(base_path().'/', '', $real->getFile()) }}:{{ $real->getLine() }}</code>
                @if ($hint)
                    <p class="do">{{ __('errorpage.hint_'.$hint, [], 'bn') }}</p>
                @endif
            </div>
        @endif
    </main>
</body>
</html>

@php($site = __('common.site_name'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('account.mail_title') }}</title>
</head>
<body style="margin:0;padding:0;background:#eef4f1;font-family:'Segoe UI','Hind Siliguri','Noto Sans Bengali',Arial,sans-serif;color:#1f2d28;">
    {{-- Inbox preview line --}}
    <div style="display:none;max-height:0;overflow:hidden;">{{ __('account.mail_code_is') }} {{ $code }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef4f1;">
        <tr>
            <td align="center" style="padding:32px 14px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:460px;background:#ffffff;border:1px solid #dbe7e1;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td align="center" style="background:#07805a;padding:22px 20px;">
                            <img src="{{ $message->embed(public_path('images/icon-192.png')) }}" width="52" height="52" alt="" style="display:block;border-radius:12px;background:#ffffff;">
                            <div style="margin-top:10px;font-size:19px;font-weight:700;color:#ffffff;">{{ $site }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 8px;text-align:center;">
                            <div style="font-size:19px;font-weight:700;">{{ __('account.mail_title') }}</div>
                            <div style="margin-top:14px;font-size:15px;line-height:1.6;">{{ __('account.mail_hello', ['name' => $name]) }}</div>
                            <div style="font-size:15px;line-height:1.6;color:#5b6b65;">{{ __('account.mail_code_is') }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:10px 28px;">
                            <div style="display:inline-block;background:#e3f4ec;border:2px dashed #07805a;border-radius:12px;padding:14px 26px;font-family:Consolas,Menlo,monospace;font-size:34px;font-weight:700;letter-spacing:8px;color:#07805a;">{{ $code }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:6px 28px 24px;font-size:13px;color:#b45309;">{{ __('account.mail_expire', ['minutes' => $minutes]) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px 22px;border-top:1px solid #e6eeea;background:#f8fbf9;font-size:13px;line-height:1.7;color:#5b6b65;text-align:center;">{{ __('account.mail_ignore', ['site' => $site]) }}</td>
                    </tr>
                </table>
                <div style="margin-top:14px;font-size:12px;color:#8a9a93;">© {{ date('Y') }} {{ $site }}</div>
            </td>
        </tr>
    </table>
</body>
</html>

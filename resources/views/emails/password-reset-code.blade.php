{{ __('account.mail_hello', ['name' => $name]) }}

{{ __('account.mail_code_is') }}

    {{ $code }}

{{ __('account.mail_expire', ['minutes' => $minutes]) }}
{{ __('account.mail_ignore', ['site' => __('common.site_name')]) }}

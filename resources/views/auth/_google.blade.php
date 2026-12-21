@if (config('services.google.client_id'))
    <a href="{{ route('auth.google') }}" class="flex items-center justify-center gap-2 rounded-lg border border-line bg-surface px-4 py-3 font-semibold hover:bg-brand-soft">
        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M23.500 12.300c0-.8-.1-1.600-.2-2.300H12v4.500h6.500a5.600 5.600 0 01-2.400 3.700v3h3.900c2.300-2.100 3.500-5.200 3.500-8.900z"/><path fill="#34A853" d="M12 24c3.200 0 6-1.100 8-2.900l-3.900-3c-1.100.7-2.500 1.200-4.100 1.200-3.100 0-5.800-2.100-6.700-5H1.300v3.100A12 12 0 0012 24z"/><path fill="#FBBC05" d="M5.300 14.300a7.200 7.200 0 010-4.600V6.600H1.300a12 12 0 000 10.800l4-3.100z"/><path fill="#EA4335" d="M12 4.800c1.800 0 3.300.6 4.600 1.800l3.400-3.400A12 12 0 001.300 6.600l4 3.100c.9-2.900 3.600-4.900 6.700-4.900z"/></svg>
        {{ __('account.login_google') }}
    </a>
    <div class="my-6 flex items-center gap-3 text-sm text-muted" aria-hidden="true">
        <span class="h-px flex-1 bg-line"></span>{{ __('account.or') }}<span class="h-px flex-1 bg-line"></span>
    </div>
@endif

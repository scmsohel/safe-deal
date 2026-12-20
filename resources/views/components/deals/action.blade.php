@props(['deal', 'action', 'label', 'tone' => 'primary', 'confirm' => null])
@php
    $btn = match ($tone) {
        'danger' => 'border border-red-600 text-red-700 hover:bg-red-50 dark:border-red-400 dark:text-red-300 dark:hover:bg-red-950',
        'neutral' => 'border border-line text-fg hover:bg-brand-soft',
        default => 'bg-brand text-brand-fg hover:opacity-90',
    };
@endphp
<form method="POST" action="{{ route('deals.act', [$deal->code, $action]) }}" class="space-y-3"
      @if ($confirm) onsubmit="return confirm(@js($confirm))" @endif>
    @csrf
    {{ $slot }}
    <button type="submit" class="rounded-lg px-4 py-2.5 text-sm font-semibold {{ $btn }}">{{ $label }}</button>
</form>

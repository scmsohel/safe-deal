@props(['state'])
@php
    $cls = match ($state->tone()) {
        'good' => 'bg-brand-soft text-brand',
        'bad' => 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200',
        'action' => 'bg-accent-soft text-fg',
        default => 'bg-brand-soft text-fg',
    };
@endphp
<span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cls }}">{{ __('deal.states.'.$state->value) }}</span>

@props(['state'])
@php
    $cls = match ($state->tone()) {
        'good' => 'sd-chip-good',
        'bad' => 'sd-chip-bad',
        'action' => 'sd-chip-action',
        default => '',
    };
@endphp
<span class="sd-chip {{ $cls }}">{{ __('deal.states.'.$state->value) }}</span>

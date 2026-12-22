@props(['state'])
@php
    $cls = match ($state->tone()) {
        'good' => 'sd-tag-good',
        'bad' => 'sd-tag-bad',
        'action' => 'sd-tag-action',
        default => '',
    };
@endphp
<span class="sd-tag {{ $cls }}">{{ __('deal.states.'.$state->value) }}</span>

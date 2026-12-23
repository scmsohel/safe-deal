@props(['on' => false, 'size' => 18])
{{-- Seal with a check: blue when NID is checked and there is a mobile number, grey when not. --}}
<span class="ui-seal {{ $on ? 'is-on' : '' }}" title="{{ $on ? __('room.verified') : __('room.unverified') }}" role="img" aria-label="{{ $on ? __('room.verified') : __('room.unverified') }}">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" aria-hidden="true"><path class="ui-seal-shape" d="M12 1.5l2.4 1.7 2.9-.2 1.2 2.7 2.6 1.3-.2 2.9L22.5 12l-1.6 2.4.2 2.9-2.6 1.3-1.2 2.7-2.9-.2L12 22.5l-2.4-1.7-2.9.2-1.2-2.7-2.6-1.3.2-2.9L1.5 12l1.6-2.4-.2-2.9 2.6-1.3 1.2-2.7 2.9.2z"/><path d="M8 12.2l2.7 2.7 5.5-5.5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</span>

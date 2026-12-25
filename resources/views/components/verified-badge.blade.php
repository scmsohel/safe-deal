@props(['on' => false, 'size' => 18, 'admin' => false])
{{-- Seal with a check: blue when NID is checked and there is a mobile number, grey when not. The admin has an own gold shield instead. --}}
@if ($admin)
<span class="ui-seal is-admin" title="{{ __('room.admin') }}" role="img" aria-label="{{ __('room.admin') }}">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5l9 3.3v6.4c0 5.6-3.9 9.6-9 11.3-5.100-1.700-9-5.700-9-11.3V4.8z" fill="#f59e0b"/><path d="M12 6.4l1.6 3.3 3.6.5-2.6 2.5.6 3.6-3.2-1.7-3.2 1.7.6-3.6-2.6-2.5 3.6-.5z" fill="#fff"/></svg>
</span>
@else
<span class="ui-seal {{ $on ? 'is-on' : '' }}" title="{{ $on ? __('room.verified') : __('room.unverified') }}" role="img" aria-label="{{ $on ? __('room.verified') : __('room.unverified') }}">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" aria-hidden="true"><path class="ui-seal-shape" d="M12 1.5l2.4 1.7 2.9-.2 1.2 2.7 2.6 1.3-.2 2.9L22.5 12l-1.6 2.4.2 2.9-2.6 1.3-1.2 2.7-2.9-.2L12 22.5l-2.4-1.7-2.9.2-1.2-2.7-2.6-1.3.2-2.9L1.5 12l1.6-2.4-.2-2.9 2.6-1.3 1.2-2.7 2.9.2z"/><path d="M8 12.2l2.7 2.7 5.5-5.5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</span>
@endif

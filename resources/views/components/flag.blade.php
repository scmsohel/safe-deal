@props(['code'])
{{-- Small flags for the language button: bn = Bangladesh, en = United Kingdom. --}}
@if ($code === 'bn')
    <svg width="22" height="15" viewBox="0 0 20 12" aria-hidden="true" style="border-radius: 2px;"><rect width="20" height="12" fill="#006a4e"/><circle cx="9" cy="6" r="4" fill="#f42a41"/></svg>
@else
    <svg width="22" height="15" viewBox="0 0 60 36" aria-hidden="true" style="border-radius: 2px;"><rect width="60" height="36" fill="#012169"/><path d="M0 0l60 36M60 0L0 36" stroke="#fff" stroke-width="7"/><path d="M0 0l60 36M60 0L0 36" stroke="#c8102e" stroke-width="3"/><path d="M30 0v36M0 18h60" stroke="#fff" stroke-width="12"/><path d="M30 0v36M0 18h60" stroke="#c8102e" stroke-width="7"/></svg>
@endif

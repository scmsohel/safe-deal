@props(['name', 'label', 'size', 'ratio' => '4 / 3', 'eager' => false])
{{-- Shows public/images/home/{name}.webp|jpg|png when the file is there, otherwise an empty box saying which picture goes here. --}}
@php
    $file = null;
    foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
        if (is_file(public_path("images/home/{$name}.{$ext}"))) {
            $file = "images/home/{$name}.{$ext}";
            break;
        }
    }
@endphp
<div {{ $attributes->class(['sd-media']) }} style="aspect-ratio: {{ $ratio }};">
    @if ($file)
        <img src="{{ asset($file) }}?v={{ filemtime(public_path($file)) }}" alt="{{ $label }}" @if (! $eager) loading="lazy" @endif>
    @else
        <div class="sd-slot">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="M4 18l5-5 4 4 3-3 4 4"/></svg>
            <b>{{ $label }}</b>
            <span>{{ $name }} · {{ $size }}</span>
        </div>
    @endif
</div>

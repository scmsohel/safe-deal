@props(['deal', 'action', 'label', 'tone' => 'primary', 'confirm' => null])
@php
    $btn = match ($tone) {
        'danger' => 'sd-btn-danger',
        'neutral' => 'sd-btn-ghost',
        default => 'sd-btn-primary',
    };
@endphp
<form method="POST" action="{{ route('deals.act', [$deal->code, $action]) }}" class="space-y-3"
      @if ($confirm) data-confirm="{{ $confirm }}" data-tone="{{ $tone }}" @endif>
    @csrf
    {{ $slot }}
    <button type="submit" class="sd-btn sd-btn-sm {{ $btn }}">{{ $label }}</button>
</form>

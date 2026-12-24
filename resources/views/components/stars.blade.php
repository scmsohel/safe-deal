@props(['value'])
{{-- Five stars filled up to the value, so 4.5 shows four and a half. --}}
<span {{ $attributes->class(['sd-star-row']) }} role="img" aria-label="{{ (float) $value }} / 5" style="--fill: {{ (float) $value * 20 }}%">★★★★★</span>

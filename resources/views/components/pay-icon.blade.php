@props(['method'])
{{-- The icon of a payment method. Put the official picture in public/images/pay/{method}.png (or .svg/.webp) to use it;
     without one, a coloured letter is shown. --}}
@php
    $file = collect(['svg', 'png', 'webp'])->map(fn ($e) => "images/pay/{$method}.{$e}")->first(fn ($f) => is_file(public_path($f)));
    $colour = ['bkash' => 'bg-pink-600', 'nagad' => 'bg-orange-600', 'rocket' => 'bg-purple-700'][$method] ?? 'bg-brand';
@endphp
@if ($file)
    <img src="{{ asset($file) }}" alt="" class="size-9 shrink-0 rounded-lg object-contain">
@else
    <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $colour }} font-bold text-white" aria-hidden="true">{{ strtoupper($method[0]) }}</span>
@endif

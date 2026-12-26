@props(['name', 'size' => 20])
@php
    // Simple line icons (24x24, stroke). Paths follow the design prototype.
    $paths = [
    'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.500-1-8-4-8-9V6zM8.5 12l2.500 2.500 4.500-5',
    'lock' => 'M6 11V8a6 6 0 0112 0v3M5 11h14v10H5z',
    'clock' => 'M12 7v5l3 2M12 21a9 9 0 100-18 9 9 0 000 18z',
    'repeat' => 'M17 2l4 4-4 4M3 11V9a3 3 0 013-3h15M7 22l-4-4 4-4M21 13v2a3 3 0 01-3 3H3',
    'scale' => 'M12 3v18M5 21h14M5 7h14M5 7l-3 7a3.5 3.5 0 006 0zM19 7l-3 7a3.5 3.5 0 006 0z',
    'doc' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
    'users' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM22 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c1-4 4.500-6 8-6s7 2 8 6',
    'box' => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
    'code' => 'M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14',
    'pen' => 'M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z',
    'tool' => 'M14 6a4 4 0 105 5l-9 9-3-3 9-9',
    'call' => 'M5 4h4l2 5-2.5 1.500a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z',
    'phone' => 'M7 3h10v18H7zM11 18h2',
    'chat' => 'M21 12a8 8 0 01-11.5 7.200L3 21l1.800-5.500A8 8 0 1121 12z',
    'ok' => 'M5 13l4 4L19 7',
    'list' => 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
    'flag' => 'M5 21V4M5 4h12l-2 4 2 4H5',
    'home' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
    'logout' => 'M9 21H5V3h4M16 17l5-5-5-5M21 12H9',
    'copy' => 'M9 9h11v11H9zM5 15H4V4h11v1',
    'check' => 'M5 12.5l4.5 4.5L19 7.5',
    'handshake' => 'M3 11l4-6 5 2 5-2 4 6-3 3M3 11l7 7a2 2 0 003 0M7 14l5-5 6 6a2 2 0 01-3 3l-1-1',
    'star' => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1-5.4-2.9-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z',
    'send' => 'M21 3L3 10.5l7 2.5 2.5 7zM10 13l11-10',
    'spark' => 'M12 3l1.8 5.2L19 10l-5.2 1.800L12 17l-1.800-5.200L5 10l5.200-1.800zM19 15l.8 2.200L22 18l-2.200.8L19 21l-.8-2.200L16 18l2.200-.8z',
    'plus' => 'M12 5v14M5 12h14',
    ];
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}><path d="{{ $paths[$name] ?? '' }}"/></svg>

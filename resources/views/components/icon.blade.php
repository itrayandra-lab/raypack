@props(['name'])
@php
    $paths = [
        'home' => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-6h4v6"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.5 3.2-5.5 6.5-5.5s5.900 2 6.500 5.500"/><path d="M16 4.800a3.500 3.500 0 0 1 0 6.600M18.500 15c1.700.8 2.700 2.600 3 5"/>',
        'truck' => '<path d="M2.5 6h11v10h-11z"/><path d="M13.500 9.500h4.500l3.500 3.500v3h-8"/><circle cx="6.500" cy="17.500" r="1.800"/><circle cx="17" cy="17.500" r="1.800"/>',
        'box' => '<path d="M12 3 21 7.500v9L12 21l-9-4.500v-9z"/><path d="M3.300 7.600 12 12l8.700-4.400M12 12v9"/>',
        'stack' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'history' => '<path d="M4 12a8 8 0 1 0 2.5-5.8L4 8.5"/><path d="M4 4v4.500h4.500M12 8v4l3 2"/>',
        'quote' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14.500 3.500V8H19M9.500 12.500h6M9.500 16.500h6"/>',
        'clipboard' => '<path d="M8 5H5.500v16h13V5H16"/><path d="M9 3h6v4H9zM9 14l2 2 4-4.500"/>',
        'send' => '<path d="M21 4 3 11l6.500 2.500L12 20z"/><path d="M9.500 13.500 21 4"/>',
        'receipt' => '<path d="M5.500 3h13v18l-2.200-1.500-2.100 1.500-2.200-1.500L9.800 21l-2.100-1.500L5.500 21z"/><path d="M9 8h6M9 12h6"/>',
        'cart' => '<path d="M3 4h2.500l2.200 11h10l2.300-8H6.200"/><circle cx="9" cy="19" r="1.500"/><circle cx="17" cy="19" r="1.500"/>',
        'chart' => '<path d="M4 4v16h16"/><path d="m7.500 15 3.500-4.500 3 2.500 5-6.500"/>',
        'badge' => '<circle cx="12" cy="8" r="4"/><path d="M4.500 21c.8-4 3.800-6 7.500-6s6.700 2 7.500 6"/>',
        'sliders' => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
        'arrow' => '<path d="M4 12h16M14 6l6 6-6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'logout' => '<path d="M14 4h5v16h-5M10 8l-4 4 4 4M6 12h9"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16.500 6.500l3 3"/>',
    ];
@endphp
<svg {{ $attributes->class(['size-[18px] shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>

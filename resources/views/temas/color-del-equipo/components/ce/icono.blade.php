@props(['nombre'])
@php
    $trazos = [
        'inicio' => '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>',
        'partidos' => '<rect x="4" y="5" width="16" height="15" rx="3.5"/><path d="M4 10h16M8.5 3v4M15.5 3v4"/>',
        'posiciones' => '<path d="M5 20v-6M12 20V5M19 20v-9"/>',
        'goleadores' => '<circle cx="12" cy="12" r="8.2"/><path d="m12 8 3.6 2.6-1.4 4.2H9.8l-1.4-4.2z"/>',
        'finales' => '<path d="M7.5 4h9v5a4.5 4.5 0 0 1-9 0zM7.5 5.5h-3c0 3 1.2 4.5 3.3 4.7M16.5 5.5h3c0 3-1.2 4.5-3.3 4.7M12 13.5V17M8.5 20h7"/>',
        'cuenta' => '<circle cx="12" cy="8.5" r="3.7"/><path d="M4.8 19.5c1-3.6 3.7-5.3 7.2-5.3s6.2 1.7 7.2 5.3"/>',
        'buscar' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 4.7 4.7"/>',
        'abajo' => '<path d="m5 9 7 7 7-7"/>',
        'tilde' => '<path d="m5 12.5 5 5L19.5 7"/>',
        'cerrar' => '<path d="m6 6 12 12M18 6 6 18"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'ce-icono']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $trazos[$nombre] !!}</svg>

@props(['foto' => null])
@php $alternativo = asset('fotos/Logo_Mitai_SinFondo.png'); @endphp
<img {{ $attributes->merge(['class' => 'ce-escudo']) }} src="{{ filled($foto) ? asset('fotos/equipos/' . $foto) : $alternativo }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ $alternativo }}';">

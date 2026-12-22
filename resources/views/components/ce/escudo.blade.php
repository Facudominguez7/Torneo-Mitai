@props(['foto' => null])
@php $alternativo = asset('logo-mitai.webp'); @endphp
<img {{ $attributes->merge(['class' => 'ce-escudo']) }} src="{{ filled($foto) ? asset('fotos/equipos/chicos/' . $foto . '.webp') : $alternativo }}" alt="" loading="lazy" onerror="this.onerror=null;this.src='{{ $alternativo }}';">

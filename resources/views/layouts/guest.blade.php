<!DOCTYPE html>
<html lang="es">
@include('head')

{{-- Pantallas de acceso y suscripción: marca arriba y formulario en una tarjeta. --}}
@php
    $compacto = $attributes->has('compacto');
@endphp

<body class="bg-brand-navy-deep font-sans text-brand-navy-deep antialiased">
    <main class="acceso @if ($compacto) acceso--compacto @endif">
        <section class="acceso-cancha">
            <a href="{{ route('home') }}" class="acceso-marca">
                <img src="{{ asset('logo-mitai.webp') }}" alt="">
                <span>
                    <strong>Torneo Mita'í</strong>
                    <span>Fútbol formativo</span>
                </span>
            </a>
        </section>

        <section class="acceso-formulario">
            <div class="acceso-formulario-in">
                {{ $slot }}

                {{ $pie ?? '' }}

                <nav aria-label="Legales" class="acceso-legales">
                    <a href="{{ route('terminos') }}">Términos y condiciones</a>
                    <a href="{{ route('privacidad') }}">Política de privacidad</a>
                </nav>
            </div>
        </section>
    </main>
</body>

</html>

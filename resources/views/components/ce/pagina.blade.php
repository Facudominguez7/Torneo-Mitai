@props(['titulo', 'bajada' => null, 'planilla' => false])
{{-- Esqueleto de las páginas de datos del tema. --}}
<main class="ce-contenido" id="contenido" tabindex="-1">
    <header class="ce-encabezado">
        <h1>{{ $titulo }}</h1>
        @if ($bajada)<p>{{ $bajada }}</p>@endif
    </header>
    {{ $slot }}
</main>

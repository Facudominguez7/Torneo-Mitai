@props(['titulo', 'bajada', 'bloques', 'vacio'])
{{-- Campeones, subcampeones y premios individuales: misma lista por bloque. --}}
<!DOCTYPE html>
<html lang="es">
{{ $cabeza }}

<body class="ce">
    {{ $navegacion }}
    <x-ce.pagina :titulo="$titulo" :bajada="$bajada">
        @foreach ($bloques as $bloque)
            <section class="ce-seccion">
                @if ($bloque['titulo'])<header><h2 class="ce-medalla" data-copa="{{ $bloque['copa'] }}">{{ $bloque['titulo'] }}</h2></header>@endif
                @if (empty($bloque['filas']))
                    <p class="ce-vacio">{{ $vacio }}</p>
                @else
                    <ul class="ce-lista ce-premios">
                        @foreach ($bloque['filas'] as $fila)
                            <li><div class="ce-fila ce-premio" data-ce-equipo="{{ $fila['equipo'] }}"><x-ce.escudo :foto="$fila['foto']" /><span><strong>{{ $fila['nombre'] }}</strong><small>{{ $fila['detalle'] }}</small></span>@isset($fila['dato'])<b>{{ $fila['dato'] }}</b>@endisset</div></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
        <x-links-legales />
    </x-ce.pagina>
</body>
</html>

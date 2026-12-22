@php
    $orden = request('sort', 'goles');
    $desde = ($equipos->currentPage() - 1) * $equipos->perPage();
@endphp
<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce">
    @include('layouts.navigation')
    <x-ce.pagina titulo="Vallas menos vencidas" bajada="Goles recibidos en grupos y finales">
        <form method="GET" action="{{ route('tabla-vallas') }}" class="ce-filtros">
            <input type="hidden" name="idEdicion" value="{{ $EdicionSeleccionada?->id }}">
            @if ($idCategoria)<input type="hidden" name="idCategoria" value="{{ $idCategoria }}">@endif
            <label class="ce-campo"><x-ce.icono nombre="buscar" /><span class="sr-only">Buscar equipo en esta página</span><input type="search" data-ce-filtrar="#ce-vallas" placeholder="Buscar en esta página" autocomplete="off"></label>
            <label class="ce-campo ce-campo--elegir"><span>Ordenar por</span>
                <select name="sort" data-ce-enviar>
                    @foreach (['goles' => 'Goles en contra', 'equipo' => 'Equipo', 'categoria' => 'Categoría'] as $clave => $texto)
                        <option value="{{ $clave }}" @selected($orden === $clave)>{{ $texto }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="ce-boton">Aplicar</button></noscript>
        </form>
        @if ($equipos->isEmpty())
            <p class="ce-vacio">No existen equipos registrados para esta selección.</p>
        @else
            <ol class="ce-lista" id="ce-vallas" start="{{ $desde + 1 }}">
                @foreach ($equipos as $equipo)
                    <li data-ce-texto="{{ $equipo->nombreEquipo }}"><div class="ce-fila ce-goleador" data-ce-equipo="{{ $equipo->nombreEquipo }}">
                        <span class="ce-orden">{{ $desde + $loop->iteration }}</span>
                        <x-ce.escudo :foto="$equipo->fotoEquipo" />
                        <span><strong>{{ $equipo->nombreEquipo }}</strong><small>{{ $equipo->nombreCategoria }}</small></span>
                        <b>{{ $equipo->golesContra }}<span class="sr-only"> goles recibidos</span></b>
                    </div></li>
                @endforeach
            </ol>
            <p class="ce-vacio" data-ce-sin-coincidencias role="status" hidden>No encontramos equipos que coincidan en esta página.</p>
            @include('partials.ce-paginacion', ['paginador' => $equipos])
        @endif
        <x-links-legales />
    </x-ce.pagina>
</body>
</html>

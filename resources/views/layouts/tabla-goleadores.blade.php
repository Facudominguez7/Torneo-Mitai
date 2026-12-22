<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce">
    @include('layouts.navigation')
    <x-ce.pagina titulo="Goleadores" :bajada="$EdicionSeleccionada?->nombre">
        <form method="GET" action="{{ route('tabla-goleadores') }}" class="ce-filtros" id="ce-goleadores-filtros" role="search">
            <input type="hidden" name="idEdicion" value="{{ $idEdicion }}">
            @if ($idCategoria)<input type="hidden" name="idCategoria" value="{{ $idCategoria }}">@endif
            <label class="ce-campo"><x-ce.icono nombre="buscar" /><span class="sr-only">Buscar jugador</span><input type="search" name="search_value" value="{{ $searchValue }}" placeholder="Buscar jugador" autocomplete="off" enterkeyhint="search"></label>
            <label class="ce-campo ce-campo--elegir"><span>Ordenar por</span>
                <select name="sort">
                    @foreach (['goles' => 'Goles', 'nombre' => 'Nombre', 'equipo' => 'Equipo', 'categoria' => 'Categoría'] as $clave => $texto)
                        <option value="{{ $clave }}" @selected($sortKey === $clave)>{{ $texto }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="ce-boton">Aplicar</button></noscript>
        </form>
        <p id="ce-goleadores-estado" class="ce-vacio" role="status" hidden></p>
        <div id="ce-goleadores-resultados" aria-busy="false">@include('partials.goleadores-resultados')</div>
        <x-links-legales />
    </x-ce.pagina>
</body>
</html>

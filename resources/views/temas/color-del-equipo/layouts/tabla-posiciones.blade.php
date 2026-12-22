<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce">
    @include('layouts.navigation')
    <x-ce.pagina titulo="Posiciones" :bajada="collect([$nombreCategoria, $GrupoSeleccionado?->nombre])->filter()->implode(' · ')">
        @if ($grupos->count() > 1)
            <nav class="ce-segmento" aria-label="Cambiar grupo">
                @foreach ($grupos as $grupo)
                    <a href="{{ route('tabla-posiciones', ['idEdicion' => $EdicionSeleccionada->id, 'idCategoria' => $idCategoria, 'idGrupo' => $grupo->id]) }}" @if ($grupo->id == $idGrupo) aria-current="page" @endif>{{ $grupo->nombre }}</a>
                @endforeach
            </nav>
        @endif
        @if ($tablaPosiciones->isEmpty())
            <p class="ce-vacio">Todavía no hay posiciones cargadas para esta categoría.</p>
        @else
            <div class="ce-lista">
                <table class="ce-tabla">
                    <caption class="sr-only">Posiciones de {{ $nombreCategoria }}</caption>
                    <thead><tr><th scope="col"><span class="sr-only">Puesto</span></th><th scope="col">Equipo</th><th scope="col"><abbr title="Puntos">Pts</abbr></th><th scope="col"><abbr title="Partidos jugados">PJ</abbr></th><th scope="col" class="ce-ancho"><abbr title="Ganados">G</abbr></th><th scope="col" class="ce-ancho"><abbr title="Empatados">E</abbr></th><th scope="col" class="ce-ancho"><abbr title="Perdidos">P</abbr></th><th scope="col" class="ce-ancho"><abbr title="Goles a favor">GF</abbr></th><th scope="col" class="ce-ancho"><abbr title="Goles en contra">GC</abbr></th><th scope="col"><abbr title="Diferencia de gol">DG</abbr></th></tr></thead>
                    <tbody>
                        @foreach ($tablaPosiciones as $fila)
                            <tr data-ce-equipo="{{ $fila->nombreEquipo }}">
                                <td>{{ $loop->iteration }}</td>
                                <td><span class="ce-equipo"><x-ce.escudo :foto="$fila->fotoEquipo" />{{ $fila->nombreEquipo }}</span></td>
                                <td class="ce-puntos">{{ $fila->puntos }}</td><td>{{ $fila->jugado }}</td><td class="ce-ancho">{{ $fila->ganado }}</td><td class="ce-ancho">{{ $fila->empatado }}</td><td class="ce-ancho">{{ $fila->perdido }}</td><td class="ce-ancho">{{ $fila->golesFavor }}</td><td class="ce-ancho">{{ $fila->golesContra }}</td><td>{{ $fila->diferenciaGoles > 0 ? '+' : '' }}{{ $fila->diferenciaGoles }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="ce-nota">Pts puntos, PJ jugados, DG diferencia de gol.</p>
        @endif
        <x-links-legales />
    </x-ce.pagina>
</body>
</html>

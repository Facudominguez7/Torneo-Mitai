@php
    $estadoFiltro = $estado ?? 'todos';
    $equipoBuscado = trim((string) ($equipo ?? ''));
    $esVistaTodas = (string) ($idFecha ?? '') === 'todas';
    $fechaActiva = $esVistaTodas || $equipoBuscado !== '' ? null : (int) (ctype_digit((string) ($idFecha ?? '')) ? $idFecha : $idFechaRelevante ?? 0);
    $base = array_filter(['idEdicion' => $idEdicion ?? null, 'idCategoria' => $idCategoria ?? null, 'estado' => $estadoFiltro === 'todos' ? null : $estadoFiltro]);
    $porFecha = $partidos->groupBy('idFechas');
    $nombresFecha = collect($fechas ?? [])->pluck('nombre', 'id');
    $nombresGrupo = collect($grupos ?? [])->keyBy('id');
    $variosGrupos = collect($grupos ?? [])->count() > 1;
@endphp
<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce" x-data="crearPlanillaPublica()">
    @include('layouts.navigation')
    <x-ce.pagina titulo="Partidos" :bajada="$EdicionSeleccionada?->nombre">
        @if ($EdicionSeleccionada)
            <form method="GET" action="{{ route('fixture') }}" class="ce-campo" role="search">
                @foreach ($base as $campo => $valor)<input type="hidden" name="{{ $campo }}" value="{{ $valor }}">@endforeach
                <x-ce.icono nombre="buscar" />
                <input type="search" name="equipo" value="{{ $equipoBuscado }}" placeholder="Buscar equipo" aria-label="Buscar equipo por nombre" enterkeyhint="search">
                @if ($equipoBuscado !== '')<a href="{{ route('fixture', $base) }}">Limpiar</a>@endif
            </form>
            <nav class="ce-segmento" aria-label="Cambiar fecha">
                <a href="{{ route('fixture', $base + ['idFecha' => 'todas']) }}" @if ($esVistaTodas) aria-current="page" @endif>Todas</a>
                @foreach (collect($fechas ?? [])->reverse() as $fecha)
                    <a href="{{ route('fixture', $base + ['idFecha' => $fecha->id]) }}" @if ($fechaActiva === (int) $fecha->id) aria-current="page" @endif>{{ $fecha->nombre }}</a>
                @endforeach
            </nav>
        @endif

        @forelse ($porFecha as $idFechaGrupo => $partidosFecha)
            @php
                $dias = $partidosFecha->pluck('horario_datetime')->filter()->map(fn ($h) => \Carbon\Carbon::parse($h)->startOfDay())->unique(fn ($d) => $d->toDateString())->sort()->values();
                $textoDia = match (true) {
                    $dias->isEmpty() => null,
                    $dias->count() === 1 => $dias->first()->locale('es')->isoFormat('dddd D [de] MMMM'),
                    default => $dias->first()->locale('es')->isoFormat('D [de] MMMM') . ' al ' . $dias->last()->locale('es')->isoFormat('D [de] MMMM'),
                };
                $bloques = $partidosFecha->sortBy('horario_datetime')->groupBy(fn ($p) => $p->idGrupo ?? 'interzonal');
            @endphp
            <section class="ce-seccion" id="fecha-{{ $idFechaGrupo }}">
                <header><h2>{{ $nombresFecha[$idFechaGrupo] ?? $partidosFecha->first()->fecha?->nombre ?? 'Fecha' }}</h2>@if ($textoDia)<p>{{ ucfirst($textoDia) }}</p>@endif</header>
                @foreach ($bloques as $idGrupoBloque => $partidosBloque)
                    @if ($variosGrupos || $idGrupoBloque === 'interzonal')
                        <h3 class="ce-subtitulo">
                            @if ($idGrupoBloque === 'interzonal')
                                Interzonales
                            @else
                                {{ collect([$nombresGrupo[$idGrupoBloque]->categoria_nombre ?? null, $nombresGrupo[$idGrupoBloque]->nombre ?? null])->filter()->implode(' · ') }}
                            @endif
                        </h3>
                    @endif
                    <ul class="ce-lista">
                        @foreach ($partidosBloque as $partido)
                            <x-ce.partido :partido="$partido" />
                        @endforeach
                    </ul>
                @endforeach
            </section>
        @empty
            <p class="ce-vacio">
                @if (! $EdicionSeleccionada)
                    Elegí una edición desde el inicio para ver sus partidos.
                @elseif ($equipoBuscado !== '')
                    No se encontraron partidos para «{{ $equipoBuscado }}». Probá con otro nombre.
                @else
                    No hay partidos cargados para esta selección.
                @endif
            </p>
        @endforelse
        <x-links-legales />
    </x-ce.pagina>
    <x-planilla-publica-modal />
</body>
</html>

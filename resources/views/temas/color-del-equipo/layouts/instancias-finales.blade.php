@php
    $esFinal = fn ($p) => preg_match('/^(?:gran\s+)?final\b/u', mb_strtolower(trim((string) $p->nombre_fase))) === 1;
    $filtrado = $selectedCopa || $selectedFase;
    $penales = fn ($p) => $p->golesEquipoLocal !== null && $p->golesEquipoLocal === $p->golesEquipoVisitante && $p->penalesEquipoLocal !== null && $p->penalesEquipoVisitante !== null
        ? $p->penalesEquipoLocal . ' - ' . $p->penalesEquipoVisitante : null;
    $cuando = fn ($p) => $p->horario ? \Carbon\Carbon::parse($p->horario)->format('d/m · H:i') : 'A confirmar';
    $limpiar = array_filter(['idEdicion' => $EdicionSeleccionada?->id, 'categoria' => $selectedCategoria]);
@endphp
<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce" x-data="crearPlanillaPublica()">
    @include('layouts.navigation')
    <x-ce.pagina titulo="Finales" :bajada="$categorias->firstWhere('id', (int) $selectedCategoria)?->nombreCategoria ?? $EdicionSeleccionada?->nombre">
        <form method="GET" action="{{ route('instancias-finales') }}" class="ce-filtros">
            <input type="hidden" name="idEdicion" value="{{ $EdicionSeleccionada?->id }}">
            @if ($selectedCategoria)<input type="hidden" name="categoria" value="{{ $selectedCategoria }}">@endif
            <label class="ce-campo ce-campo--elegir"><span>Copa</span>
                <select name="copa" data-ce-enviar><option value="">Todas</option>@foreach ($copas as $copa)<option value="{{ $copa->id }}" @selected($selectedCopa == $copa->id)>{{ $copa->nombre }}</option>@endforeach</select>
            </label>
            <label class="ce-campo ce-campo--elegir"><span>Fase</span>
                <select name="fase" data-ce-enviar><option value="">Todas</option>@foreach ($fases as $fase)<option value="{{ $fase->id }}" @selected($selectedFase == $fase->id)>{{ $fase->nombre }}</option>@endforeach</select>
            </label>
            <noscript><button type="submit" class="ce-boton">Aplicar</button></noscript>
        </form>

        @forelse ($partidos->groupBy('nombre_categoria') as $nombreCategoria => $partidosCategoria)
            @php [$finales, $camino] = $partidosCategoria->partition($esFinal); @endphp
            <section class="ce-seccion">
                @unless ($selectedCategoria)<header><h2>{{ $nombreCategoria }}</h2></header>@endunless
                @if ($finales->isNotEmpty())
                    <div class="ce-copas">
                        @foreach ($finales->groupBy('nombre_copa')->sortBy(fn ($items) => $items->first()->orden_copa) as $nombreCopa => $partidosCopa)
                            <section class="ce-copa" data-copa="{{ \Illuminate\Support\Str::slug(str_replace("'", '', $nombreCopa)) }}">
                                <h3>{{ $nombreCopa ?: 'Final' }}</h3>
                                <ul>@foreach ($partidosCopa as $partido)<x-ce.partido :partido="$partido" tipo="instancia_final" :horario="$partido->horario" :detalle="$cuando($partido)" :penales="$penales($partido)" :global="$partido->resultadoGlobal" />@endforeach</ul>
                            </section>
                        @endforeach
                    </div>
                @endif
                @foreach ($camino->groupBy('nombre_fase')->sortBy(fn ($items) => $items->first()->orden_fase) as $nombreFase => $partidosFase)
                    <details class="ce-fase" @if ($filtrado || $finales->isEmpty() || ($selectedCategoria && $loop->first)) open @endif>
                        <summary>{{ $nombreFase }} <x-ce.icono nombre="abajo" /></summary>
                        <ul>@foreach ($partidosFase as $partido)<x-ce.partido :partido="$partido" tipo="instancia_final" :horario="$partido->horario" :detalle="collect([$partido->nombre_copa, $cuando($partido)])->filter()->implode(' · ')" :penales="$penales($partido)" :global="$partido->resultadoGlobal" />@endforeach</ul>
                    </details>
                @endforeach
            </section>
        @empty
            <p class="ce-vacio">No hay partidos de finales para esta selección. @if ($filtrado)<a href="{{ route('instancias-finales', $limpiar) }}">Limpiar filtros</a>@endif</p>
        @endforelse
        <x-links-legales />
    </x-ce.pagina>
    <x-planilla-publica-modal />
</body>
</html>

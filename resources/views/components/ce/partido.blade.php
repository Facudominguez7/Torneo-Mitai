@props(['partido', 'tipo' => 'partido', 'horario' => null, 'detalle' => null, 'penales' => null, 'global' => null])
{{-- Fila de partido: toda la fila abre la planilla cuando existe. --}}
@php
    $horario = $horario ?? $partido->horario_datetime ?? null;
    $cuando = filled($horario) ? \Carbon\Carbon::parse($horario) : null;
    $jugado = ! is_null($partido->golesEquipoLocal) && ! is_null($partido->golesEquipoVisitante);
    $desempate = $jugado && $partido->golesEquipoLocal == $partido->golesEquipoVisitante && filled($penales)
        ? $partido->penalesEquipoLocal <=> $partido->penalesEquipoVisitante
        : ($jugado ? $partido->golesEquipoLocal <=> $partido->golesEquipoVisitante : 0);
    $token = data_get($partido, 'public_token');
    $planilla = filled($token) ? route('planillas-publicas.show', ['tipoPartido' => $tipo, 'publicToken' => $token]) : null;
    $detalle ??= collect([$cuando?->format('H:i') ?? 'A confirmar', filled($partido->cancha) ? 'C' . $partido->cancha : null])->filter()->implode(' · ');
    $etiqueta = $planilla ? 'button' : 'div';
@endphp
<li class="partido-card" id="partido-{{ $partido->id }}">
    <{{ $etiqueta }} class="ce-fila ce-partido" @if ($planilla) type="button" x-on:click='abrirPlanilla(@json($planilla))' @endif>
        <span class="ce-local {{ $desempate < 0 ? 'ce-pierde' : '' }}"><span class="ce-nombre">{{ $partido->nombre_local }}</span><x-ce.escudo :foto="$partido->foto_local" /></span>
        <span class="ce-resultado">
            <b>{{ $jugado ? $partido->golesEquipoLocal . ' - ' . $partido->golesEquipoVisitante : 'vs' }}</b>
            <small>@foreach (explode(' · ', $detalle) as $dato)<span>{{ $dato }}</span>@endforeach</small>
            @if ($penales)<small>Pen. {{ $penales }}</small>@endif
            @if ($global)<small>Global {{ $global }}</small>@endif
        </span>
        <span class="ce-visitante {{ $desempate > 0 ? 'ce-pierde' : '' }}"><x-ce.escudo :foto="$partido->foto_visitante" /><span class="ce-nombre">{{ $partido->nombre_visitante }}</span></span>
        @if ($planilla)<span class="sr-only">Ver planilla</span>@endif
    </{{ $etiqueta }}>
</li>

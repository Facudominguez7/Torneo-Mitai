@php $desde = ($goleadores_t->currentPage() - 1) * $goleadores_t->perPage(); @endphp
@if ($goleadores_t->isEmpty())
    <p class="ce-vacio">
        @if ($searchValue !== '')
            No encontramos goleadores para «{{ $searchValue }}».
            <a href="{{ route('tabla-goleadores', array_filter(['idEdicion' => $idEdicion ?? null, 'idCategoria' => $idCategoria ?? null, 'sort' => $sort ?? null, 'dir' => $dir ?? null])) }}">Limpiar búsqueda</a>
        @else
            Todavía no hay goleadores cargados para esta selección.
        @endif
    </p>
@else
    <ol class="ce-lista" start="{{ $desde + 1 }}">
        @foreach ($goleadores_t as $goleador)
            <li><div class="ce-fila ce-goleador" data-ce-equipo="{{ $goleador->nombreEquipo }}">
                <span class="ce-orden">{{ $desde + $loop->iteration }}</span>
                <x-ce.escudo :foto="$goleador->fotoEquipo" />
                <span><strong>{{ $goleador->nombreJugador }}</strong><small>{{ $goleador->nombreEquipo }}@if (! $idCategoria) · {{ $goleador->nombreCategoria }}@endif</small></span>
                <b>{{ $goleador->cantidadGoles }}<span class="sr-only"> goles</span></b>
            </div></li>
        @endforeach
    </ol>
@endif
@include('partials.ce-paginacion', ['paginador' => $goleadores_t])

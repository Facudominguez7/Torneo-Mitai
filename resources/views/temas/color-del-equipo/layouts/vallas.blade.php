@php
    $bloques = [['titulo' => null, 'copa' => null, 'filas' => collect($vallas)->map(fn ($premio) => ['nombre' => $premio['nombre_jugador'], 'equipo' => $premio['nombre_equipo'], 'foto' => $premio['foto_equipo'], 'detalle' => $premio['nombre_equipo'] . ' · ' . $premio['categoria_nombre'] . ' · ' . ($premio['goles_recibidos'] ?? 0) . ' goles recibidos'])->all()]];
@endphp
<x-ce.premiados titulo="Vallas premiadas" :bajada="$EdicionSeleccionada?->nombre ?? 'Elegí una edición'" :bloques="$bloques" vacio="Sin registros para la edición seleccionada.">
    <x-slot:cabeza>@include('head')</x-slot>
    <x-slot:navegacion>@include('layouts.navigation')</x-slot>
</x-ce.premiados>

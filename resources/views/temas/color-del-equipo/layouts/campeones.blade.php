@php
    $filas = fn ($coleccion) => $coleccion->map(fn ($premio) => ['nombre' => $premio->equipo->nombre ?? 'Equipo por confirmar', 'equipo' => $premio->equipo->nombre ?? null, 'foto' => $premio->equipo->foto ?? null, 'detalle' => $premio->categoria->nombreCategoria ?? 'Categoría'])->all();
    $bloques = [
        ['titulo' => 'Copa de Oro', 'copa' => 'copa-de-oro', 'filas' => $filas($campeonesOro)],
        ['titulo' => 'Copa de Plata', 'copa' => 'copa-de-plata', 'filas' => $filas($campeonesPlata)],
        ['titulo' => 'Copa de Bronce', 'copa' => 'copa-de-bronce', 'filas' => $filas($campeonesBronce)],
        ['titulo' => "Copa Mita'í", 'copa' => 'copa-mitai', 'filas' => $filas($campeonesMitai)],
    ];
@endphp
<x-ce.premiados titulo="Campeones" :bajada="$EdicionSeleccionada?->nombre ?? 'Elegí una edición'" :bloques="$bloques" vacio="Sin equipos registrados en esta copa.">
    <x-slot:cabeza>@include('head')</x-slot>
    <x-slot:navegacion>@include('layouts.navigation')</x-slot>
</x-ce.premiados>

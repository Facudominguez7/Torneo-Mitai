@section('tituloSeo', 'Torneo Mitai | Fútbol Infantil')
@section('descripcionSeo', 'Fixture, tablas de posiciones, goleadores y campeones del Torneo Mitai de fútbol infantil')
@php $edicionActual = $EdicionSeleccionada ?? $ultimaEdicion; @endphp
<!DOCTYPE html>
<html lang="es">
@include('head')

<body class="ce" x-data="crearPlanillaPublica()" x-on:ce-planilla.window="abrirPlanilla($event.detail)">
    @include('layouts.navigation')

    <main class="ce-contenido" id="contenido" tabindex="-1">
        @php
            $avisos = array_filter([
                'exito' => session('success') ?? session('status') ?? (request()->query('verified') == '1' ? '¡Correo verificado! Ahora vas a recibir las novedades del torneo.' : null) ?? session('suscripcion'),
                'error' => session('error') ?? ($errors->suscripcion->any() ? 'Revisá los datos de la suscripción.' : null),
                'atencion' => session('warning'),
                'info' => session('info'),
            ]);
        @endphp
        @foreach ($avisos as $tipo => $mensaje)
            <p class="ce-aviso ce-aviso--{{ $tipo }}" role="{{ $tipo === 'error' ? 'alert' : 'status' }}">{{ $mensaje }}@if ($tipo === 'error' && $errors->suscripcion->any()) <a href="#avisos-por-correo">Ir al formulario</a>@endif</p>
        @endforeach

        <section id="ce-equipo" class="ce-portada" data-edicion="{{ $edicionActual?->id }}" aria-live="polite">
            <div class="ce-portada-pregunta">
                <h1>¿De qué equipo sos?</h1>
                <p>Elegí tu equipo y mirá sus partidos, resultados y posición.</p>
                <button type="button" class="ce-vidrio ce-pildora ce-buscador" data-ce-elegir aria-haspopup="dialog"><x-ce.icono nombre="buscar" /> Buscá tu equipo</button>
            </div>
        </section>
        <div id="ce-equipo-detalle" class="ce-rejilla"></div>

        @if ($edicionActual)
            <div class="ce-rejilla">
                <section class="ce-seccion">
                    <header><h2>Partidos y tablas</h2></header>
                    <ul class="ce-lista">
                        @foreach (['fixture' => 'Partidos', 'tabla-posiciones' => 'Tabla de posiciones', 'tabla-goleadores' => 'Goleadores', 'tabla-vallas' => 'Vallas menos vencidas', 'instancias-finales' => 'Finales'] as $ruta => $titulo)
                            <li><a class="ce-fila ce-acceso" data-ce-seccion="{{ $ruta }}" href="{{ route($ruta, ['idEdicion' => $edicionActual->id]) }}">{{ $titulo }} <x-ce.icono nombre="abajo" /></a></li>
                        @endforeach
                    </ul>
                </section>
                <section class="ce-seccion">
                    <header><h2>Premios de la edición</h2></header>
                    <ul class="ce-lista">
                        @foreach (['campeones' => 'Campeones', 'subcampeones' => 'Subcampeones', 'goleadores' => 'Goleadores premiados', 'vallas' => 'Vallas premiadas'] as $ruta => $titulo)
                            <li><a class="ce-fila ce-acceso" href="{{ route($ruta, ['idEdicion' => $edicionActual->id]) }}">{{ $titulo }} <x-ce.icono nombre="abajo" /></a></li>
                        @endforeach
                    </ul>
                </section>
            </div>
        @endif

        <section id="avisos-por-correo" class="ce-seccion ce-angosta" aria-labelledby="avisos-por-correo-titulo">
            <header><h2 id="avisos-por-correo-titulo">Avisos por correo</h2></header>
            <div class="ce-tarjeta">
                <p class="ce-suave">El resumen de cada fecha y la próxima fecha, en tu correo.</p>
                <x-suscripcion.formulario />
            </div>
        </section>
        <x-links-legales />
    </main>

    <dialog class="ce-hoja ce-vidrio" id="ce-elegir" aria-labelledby="ce-elegir-titulo">
        <header>
            <h2 id="ce-elegir-titulo">Elegí tu equipo</h2>
            <button type="button" class="ce-cerrar" data-ce-cerrar aria-label="Cerrar"><x-ce.icono nombre="cerrar" /></button>
        </header>
        <div class="ce-hoja-cuerpo">
            <label class="ce-campo"><x-ce.icono nombre="buscar" /><span class="sr-only">Buscar equipo</span><input type="search" id="ce-elegir-buscar" autocomplete="off" placeholder="Nombre del equipo o categoría"></label>
            <ul class="ce-lista" id="ce-elegir-lista"></ul>
            <p class="ce-vacio" id="ce-elegir-vacio" role="status" hidden>{{ $equiposDeLaEdicion->isEmpty() ? 'Todavía no hay equipos cargados en esta edición.' : 'No encontramos equipos con ese nombre.' }}</p>
        </div>
    </dialog>
    <script type="application/json" id="ce-equipos">@json($equiposDeLaEdicion->values())</script>
    <x-planilla-publica-modal />
</body>
</html>

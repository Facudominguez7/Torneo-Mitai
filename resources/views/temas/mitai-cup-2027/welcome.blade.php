@section('tituloSeo', 'Torneo Mitai | Fútbol Infantil')
@section('descripcionSeo', 'Fixture, tablas de posiciones, goleadores y campeones del Torneo Mitai de fútbol infantil')
<!DOCTYPE html>
<html lang="es">
@include('head')

{{-- Home del tema Mitai Cup 2027 (S2, S3, S8–S10): mismas secciones, orden,
     datos reales y flujos que la home actual; cambia solo la capa visual.
     Capa visual: "Cartel moderno" del prototipo aprobado
     design/mitai-cup-2027-modern/prototipo-mitai-cup-2027.html. --}}
<body class="tm-home min-h-screen bg-tema-fondo text-tema-tinta antialiased transition-colors duration-300">
    @include('layouts.navigation')
    <main class="tm-velo-host relative">
        <x-marca-agua-portal />

        {{-- Alertas del sistema --}}
        @if (session()->has('warning') || session()->has('success') || session()->has('error') || session()->has('info') || session()->has('status') || request()->query('verified') == '1')
            <div class="mx-auto max-w-3xl px-4 pt-6 sm:px-6">
                @if (request()->query('verified') == '1')
                    <div class="mb-3 flex items-start gap-4 rounded-2xl border border-green-200 bg-white p-4 shadow-lg" role="alert">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-green-100">
                            <i class="fa-solid fa-envelope-circle-check text-lg text-green-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="mb-1 text-sm font-bold text-green-700">¡Email verificado correctamente!</h3>
                            <p class="text-sm leading-relaxed text-slate-600">Ahora recibirás notificaciones sobre las novedades del torneo.</p>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-slate-400 transition hover:text-slate-600">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="mb-3 flex items-start gap-4 rounded-2xl border border-yellow-200 bg-white p-4 shadow-lg" role="alert">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-yellow-100">
                            <i class="fa-solid fa-triangle-exclamation text-lg text-yellow-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="mb-1 text-sm font-bold text-yellow-700">Atención</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ session('warning') }}</p>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-slate-400 transition hover:text-slate-600">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                @endif

                @if (session('success') || session('status'))
                    <div class="mb-3 flex items-start gap-4 rounded-2xl border border-green-200 bg-white p-4 shadow-lg" role="alert">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-green-100">
                            <i class="fa-solid fa-check text-lg text-green-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="mb-1 text-sm font-bold text-green-700">¡Éxito!</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ session('success') ?? session('status') }}</p>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-slate-400 transition hover:text-slate-600">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-3 flex items-start gap-4 rounded-2xl border border-red-200 bg-white p-4 shadow-lg" role="alert">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-red-100">
                            <i class="fa-solid fa-circle-xmark text-lg text-red-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="mb-1 text-sm font-bold text-red-700">Error</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ session('error') }}</p>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-slate-400 transition hover:text-slate-600">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                @endif

                @if (session('info'))
                    <div class="mb-3 flex items-start gap-4 rounded-2xl border border-blue-200 bg-white p-4 shadow-lg" role="alert">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-blue-100">
                            <i class="fa-solid fa-circle-info text-lg text-blue-600"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="mb-1 text-sm font-bold text-blue-700">Información</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ session('info') }}</p>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-slate-400 transition hover:text-slate-600">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        @if (session('suscripcion') || $errors->suscripcion->any())
            <div id="suscripcion-aviso" class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 lg:px-8">
                @if (session('suscripcion'))
                    <x-acceso.aviso tipo="exito">{{ session('suscripcion') }}</x-acceso.aviso>
                @else
                    <x-acceso.aviso tipo="error">
                        <a href="#avisos-por-correo" class="underline underline-offset-4">Revisá los datos de la suscripción.</a>
                    </x-acceso.aviso>
                @endif
            </div>
        @endif

        @php
            $edicionActual = $EdicionSeleccionada ?? $ultimaEdicion;
        @endphp

        {{-- Cartel "Cartel moderno": logo Mitai Cup, selector de edición, titular
             con subrayado naranja, bajada y chico recortado. --}}
        <header class="intro">
            <div class="cartel">
                <div class="cartel-decoro" aria-hidden="true">
                    <span class="brillo-chico"></span>
                    <img class="chico" src="{{ asset('temas/mitai-cup-2027/chico-remate.webp') }}" alt="" width="412" height="708">
                </div>
                <div class="cartel-contenido">
                    <span class="logo-cartel"><img src="{{ asset('temas/mitai-cup-2027/logo-mitai-cup.webp') }}" alt="Mitai Cup" width="866" height="392"></span>

                    {{-- Selector de edición: mismos ids, roles y data-url que consume resources/js/welcome.js --}}
                    <div id="selector-edicion" class="tm-selector-edicion">
                        <div class="selector-caja">
                        <span id="etiqueta-edicion"
                            class="micro">
                            {{ __('Edición') }}
                        </span>
                        <button type="button" id="idEdicion" class="tm-selector-disparador" data-vidrio="selector"
                            aria-haspopup="listbox" aria-expanded="false"
                            aria-labelledby="etiqueta-edicion idEdicion">
                            <i class="reflejo" aria-hidden="true"></i>
                            <span class="tm-selector-texto">{{ optional($edicionActual)->nombre ?? __('Seleccione una edición') }}</span>
                            <svg class="tm-selector-flecha" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 5l4 4 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        {{-- Hoja casi opaca en ambos temas: sin data-vidrio, el tinte
                             oscuro del motor de vidrio volvería las opciones ilegibles. --}}
                        <ul id="lista-ediciones" class="tm-selector-lista" role="listbox"
                            aria-label="{{ __('Seleccionar edición del torneo') }}">
                            <li role="option" id="opcion-edicion-vacia" data-url="{{ route('home') }}"
                                aria-selected="{{ $edicionActual ? 'false' : 'true' }}">
                                {{ __('Seleccione una edición') }}
                                <svg class="tm-selector-check" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M2.5 7.5l3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </li>
                            @foreach ($ediciones as $edicion)
                                <li role="option" id="opcion-edicion-{{ $edicion->id }}"
                                    data-url="{{ route('home', ['idEdicion' => $edicion->id]) }}"
                                    aria-selected="{{ optional($edicionActual)->id === $edicion->id ? 'true' : 'false' }}">
                                    {{ $edicion->nombre }}
                                    <svg class="tm-selector-check" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M2.5 7.5l3 3 6-6.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </li>
                            @endforeach
                        </ul>
                        </div>
                    </div>

                    <h1 class="titulo-vista" id="titulo-pagina" tabindex="-1">¿De qué <span class="subrayado">equipo<svg class="swash" viewBox="0 0 240 20" preserveAspectRatio="none" aria-hidden="true"><path d="M4 15C42 4.5 90 2.5 126 8c28 4.3 66 8.6 110 2.4" fill="none" stroke="#FF7A1A" stroke-width="7.5" stroke-linecap="round"/></svg></span> sos?</h1>
                    <p class="bajada">Elegí tu equipo y mirá sus partidos, resultados y posición.</p>
                </div>
            </div>

        @if (isset($equiposDeLaEdicion) && $edicionActual)
            {{-- Buscador del equipo seguido: mismos IDs que consume resources/js/welcome.js --}}
            <section id="seguir-equipo-bloque" data-id-edicion="{{ $edicionActual->id }}" class="buscador-envoltorio">
                <div id="seguir-equipo-selector" class="selector-buscador">
                    <label for="seguir-equipo-buscador" class="sr-only">Buscar tu equipo</label>
                    <div class="buscador" data-vidrio="buscador">
                        <i class="reflejo" aria-hidden="true"></i>
                        <svg class="lupa" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                            <circle cx="9.5" cy="9.5" r="6.5" stroke="currentColor" stroke-width="2.2"/>
                            <path d="M14.5 14.5L19 19" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                        <input id="seguir-equipo-buscador" type="search" autocomplete="off"
                            placeholder="Buscá tu equipo, ej: River Plate"
                            aria-describedby="seguir-equipo-sin-resultados" aria-expanded="false">
                        <kbd>Enter</kbd>
                    </div>
                    <ul id="seguir-equipo-lista" role="listbox" data-vidrio="menu" aria-label="Equipos que coinciden"
                        class="sugerencias hidden">
                    </ul>
                    <p id="seguir-equipo-sin-resultados" data-vidrio="aviso" class="sin-resultados hidden">
                        {{ $equiposDeLaEdicion->isEmpty() ? 'Todavía no hay equipos cargados en esta edición.' : 'No encontramos equipos con ese nombre.' }}
                    </p>
                </div>
                {{-- Panel del equipo seguido: lo arma resources/js/welcome.js con /equipo-seguido --}}
                <div id="seguir-equipo-card" aria-live="polite" class="tarjeta-equipo hidden"></div>

                <script type="application/json" id="seguir-equipo-datos">@json($equiposDeLaEdicion->values())</script>
            </section>
        @endif
        </header>

        <div class="contenido-home">
            {{-- Accesos al torneo --}}
            @if ($edicionActual)
                <section aria-label="Accesos al torneo" class="accesos">
                    <h2 class="rotulo">O explorá todo el torneo</h2>

                    <div class="grupo">
                        <div class="grupo-cab">
                            <span class="cuadro" aria-hidden="true"></span>
                            <h3>Partidos y tablas</h3>
                        </div>
                        <div class="filas">
                            <a class="fila" href="{{ route('tabla-posiciones', ['idEdicion' => $edicionActual->id]) }}">
                                <span class="titulo">Tabla de posiciones</span>
                                <svg class="chev" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7h8M7.5 3.5L11 7l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <a class="fila" href="{{ route('tabla-goleadores', ['idEdicion' => $edicionActual->id]) }}">
                                <span class="titulo">Goleadores</span>
                                <svg class="chev" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7h8M7.5 3.5L11 7l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <a class="fila" href="{{ route('instancias-finales', ['idEdicion' => $edicionActual->id]) }}">
                                <span class="titulo">Finales</span>
                                <svg class="chev" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7h8M7.5 3.5L11 7l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <a class="fila" href="{{ route('tabla-vallas', ['idEdicion' => $edicionActual->id]) }}">
                                <span class="titulo">Vallas menos vencidas</span>
                                <svg class="chev" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7h8M7.5 3.5L11 7l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </div>
                    </div>

                    <div class="grupo">
                        <div class="grupo-cab">
                            <span class="cuadro" aria-hidden="true"></span>
                            <h3>Premios de la edición</h3>
                        </div>
                        <div class="filas">
                            @foreach (['campeones' => 'Campeones', 'subcampeones' => 'Subcampeones', 'goleadores' => 'Goleadores premiados', 'vallas' => 'Vallas premiadas'] as $ruta => $etiqueta)
                                <a class="fila" href="{{ route($ruta, ['idEdicion' => $edicionActual->id]) }}">
                                    <span class="titulo">{{ $etiqueta }}</span>
                                    <svg class="chev" viewBox="0 0 14 14" aria-hidden="true"><path d="M3 7h8M7.5 3.5L11 7l-3.5 3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- Avisos por correo: los mismos para todos, sin depender del equipo seguido --}}
            <section id="avisos-por-correo" aria-labelledby="avisos-por-correo-titulo" class="avisos">
                <h2 id="avisos-por-correo-titulo" class="rotulo">Avisos por correo</h2>
                <p class="nota-intro">El resumen de cada fecha y la próxima fecha, en tu correo.</p>
                <div class="form">
                    <x-suscripcion.formulario />
                </div>
            </section>
        </div>
    </main>

    <x-links-legales />
    <x-tab-bar-movil :edicion="$edicionActual" />
</body>

</html>

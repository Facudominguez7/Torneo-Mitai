@php
    $edicionActiva = $EdicionSeleccionada ?? $ultimaEdicion ?? null;
    $ceEdicion = $edicionActiva ? ['idEdicion' => $edicionActiva->id] : [];

    // La categoría elegida acompaña a la persona entre secciones.
    $ceRutasConCategoria = ['fixture' => 'idCategoria', 'tabla-posiciones' => 'idCategoria', 'tabla-goleadores' => 'idCategoria', 'tabla-vallas' => 'idCategoria', 'instancias-finales' => 'categoria'];
    $ceRutasConEdicion = ['home', 'campeones', 'subcampeones', 'goleadores', 'vallas'];
    $ceRuta = request()->route()?->getName();
    $ceCategorias = isset($ceRutasConCategoria[$ceRuta]) ? collect($categorias ?? []) : collect();
    $ceCategoria = $ceCategorias->firstWhere('id', (int) ($selectedCategoria ?? $idCategoria ?? request('idCategoria')));
    $ceEnlace = fn (string $ruta, $categoria) => route($ruta, $ceEdicion + ($categoria && isset($ceRutasConCategoria[$ruta]) ? [$ceRutasConCategoria[$ruta] => $categoria->id] : []));

    $ceSecciones = [
        'inicio' => ['Inicio', 'home'],
        'partidos' => ['Partidos', 'fixture'],
        'posiciones' => ['Posiciones', 'tabla-posiciones'],
        'goleadores' => ['Goleadores', 'tabla-goleadores'],
        'finales' => ['Finales', 'instancias-finales'],
    ];
@endphp
<a class="ce-salto" href="#contenido">Ir al contenido</a>
<svg width="0" height="0" class="ce-defs" aria-hidden="true"><defs id="ce-lentes"></defs></svg>
<div class="ce-fondo" id="ce-fondo" aria-hidden="true"><i></i></div>
<script>
    // Antes del primer pintado: color del escudo y aspecto elegidos en visitas anteriores.
    try {
        var ceColor = localStorage.getItem('mitai_equipo_color');
        if (ceColor && ceColor.indexOf('data:image/') === 0) document.querySelector('#ce-fondo i').style.backgroundImage = 'url(' + ceColor + ')';
        if (localStorage.getItem('mitai_vidrio') === 'opaco') document.documentElement.dataset.vidrio = 'opaco';
    } catch (e) { /* Sin almacenamiento: quedan los colores de la marca. */ }
</script>
<div class="ce-borde ce-borde--arriba" aria-hidden="true"></div>
<div class="ce-borde ce-borde--abajo" aria-hidden="true"></div>

<header id="nav-principal" class="ce-barra" data-edicion="{{ $edicionActiva?->id }}">
    <a class="ce-vidrio ce-redondo ce-marca" href="{{ route('home', $ceEdicion) }}" aria-label="Torneo Mita'í, inicio">
        <img src="{{ asset('logo-mitai.webp') }}" alt="" width="30" height="30">
    </a>
    <span class="ce-barra-titulo" aria-hidden="true"></span>

    @if ($ceCategorias->isNotEmpty())
        <x-ce.menu rotulo="Categoría: {{ $ceCategoria?->nombreCategoria ?? 'todas' }}">
            <x-slot:etiqueta class="ce-pildora"><span>{{ $ceCategoria ? trim(preg_replace('/categor[ií]a/iu', '', $ceCategoria->nombreCategoria)) : 'Categoría' }}</span><x-ce.icono nombre="abajo" /></x-slot>
            <p>Categoría</p>
            @if ($ceRuta !== 'tabla-posiciones')
                <a href="{{ $ceEnlace($ceRuta, null) }}" @if (! $ceCategoria) aria-current="true" @endif>Todas <x-ce.icono nombre="tilde" /></a>
            @endif
            @foreach ($ceCategorias as $ceOpcion)
                <a href="{{ $ceEnlace($ceRuta, $ceOpcion) }}" @if ($ceOpcion->id === $ceCategoria?->id) aria-current="true" @endif>{{ $ceOpcion->nombreCategoria }} <x-ce.icono nombre="tilde" /></a>
            @endforeach
        </x-ce.menu>
    @elseif (in_array($ceRuta, $ceRutasConEdicion, true) && isset($ediciones))
        <x-ce.menu rotulo="Edición: {{ $edicionActiva?->nombre ?? 'elegir' }}">
            <x-slot:etiqueta class="ce-pildora"><span>{{ $edicionActiva?->nombre ?? 'Edición' }}</span><x-ce.icono nombre="abajo" /></x-slot>
            <p>Edición</p>
            @foreach ($ediciones->sortByDesc('id') as $ceOpcion)
                <a href="{{ route($ceRuta, ['idEdicion' => $ceOpcion->id]) }}" @if ($ceOpcion->id === $edicionActiva?->id) aria-current="true" @endif>{{ $ceOpcion->nombre }} <x-ce.icono nombre="tilde" /></a>
            @endforeach
        </x-ce.menu>
    @endif

    <x-ce.menu rotulo="{{ auth()->check() ? 'Cuenta de ' . (Auth::user()->name ?? Auth::user()->email) : 'Cuenta y apariencia' }}">
        <x-slot:etiqueta class="ce-redondo">
            @auth
                {{-- Google rechaza las fotos pedidas con referer; si igual fallan, queda la inicial. --}}
                @if (filled(Auth::user()->google_avatar))<img class="ce-avatar" src="{{ Auth::user()->google_avatar }}" alt="" referrerpolicy="no-referrer" onerror="this.hidden = true; this.nextElementSibling.hidden = false">@endif
                <span class="ce-inicial" @if (filled(Auth::user()->google_avatar)) hidden @endif>{{ mb_strtoupper(mb_substr(Auth::user()->name ?? Auth::user()->email, 0, 1)) }}</span>
            @else<x-ce.icono nombre="cuenta" />@endauth
        </x-slot>
        @auth
            <p>{{ Auth::user()->name ?? Auth::user()->email }}</p>
            @if (Auth::user()->rol === 'admin')
                <a href="{{ route('admin', $ceEdicion) }}">Panel de administración</a>
            @endif
            <a href="{{ route('profile.edit', $ceEdicion) }}">Perfil</a>
        @else
            <a href="{{ route('login') }}"><strong>Iniciar sesión</strong></a>
        @endauth
        <a href="{{ route('suscripcion.create') }}">Avisos por correo</a>
        <p>Apariencia</p>
        <button type="button" id="btn-tema" role="switch" aria-checked="false">Modo oscuro <span class="ce-llave" aria-hidden="true"></span></button>
        <button type="button" id="ce-opaco" role="switch" aria-checked="false">Vidrio más opaco <span class="ce-llave" aria-hidden="true"></span></button>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Cerrar sesión</button>
            </form>
        @endauth
    </x-ce.menu>
</header>

<nav class="ce-pestanas ce-vidrio" aria-label="Secciones">
    <span class="ce-gota" aria-hidden="true"></span>
    @foreach ($ceSecciones as $ceIcono => [$ceTitulo, $ceDestino])
        <a href="{{ $ceEnlace($ceDestino, $ceCategoria) }}" data-ce-seccion="{{ $ceDestino }}" @if (request()->routeIs($ceDestino)) aria-current="page" @endif><x-ce.icono :nombre="$ceIcono" /><span>{{ $ceTitulo }}</span></a>
    @endforeach
    <div class="ce-pestanas-mas">
        <p>Más del torneo</p>
        @foreach (['tabla-vallas' => 'Vallas menos vencidas', 'campeones' => 'Campeones', 'subcampeones' => 'Subcampeones', 'goleadores' => 'Goleadores premiados', 'vallas' => 'Vallas premiadas'] as $ceDestino => $ceTitulo)
            <a href="{{ $ceEnlace($ceDestino, $ceCategoria) }}" @if (request()->routeIs($ceDestino)) aria-current="page" @endif>{{ $ceTitulo }}</a>
        @endforeach
    </div>
</nav>
<a class="ce-vidrio ce-redondo ce-buscar" href="{{ route('home', $ceEdicion) }}#elegir-equipo" data-ce-elegir aria-label="Buscar tu equipo"><x-ce.icono nombre="buscar" /></a>

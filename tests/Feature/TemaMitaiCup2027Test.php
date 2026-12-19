<?php

// T3 (S2, S3, S5, S8–S10): primer tema real, `mitai-cup-2027`. La edición
// guarda el slug en `ediciones.tema`; la home resuelve las vistas del tema
// (resources/views/temas/mitai-cup-2027) y su entrada CSS propia. Una edición
// sin tema sigue mostrando la home actual con la marca de agua del logo.

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Goleador;
use App\Models\VallaMenosVencida;
use App\Services\TemaEdicionService;
use Illuminate\Foundation\Vite;

function temaCup2027EspiaVite(): object
{
    $espia = new class
    {
        /** @var array<int, string> */
        public array $entradas = [];

        public function __invoke($entradas, $buildDirectory = null): string
        {
            $this->entradas = collect($entradas)->values()->all();

            return '';
        }
    };

    app()->instance(Vite::class, $espia);

    return $espia;
}

function temaCup2027EdicionConEquipo(?string $tema): Edicion
{
    $edicion = Edicion::create([
        'nombre' => 'Mitai Cup 2027',
        'jugadores_por_planilla' => 18,
        'tema' => $tema,
    ]);

    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 14']);
    Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 12']);
    $equipo = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Tigres',
        'foto' => 'tigres.png',
    ]);
    EquipoEdicion::create([
        'idEquipo' => $equipo->id,
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'golesContra' => 3,
    ]);
    Goleador::create([
        'nombre' => 'Román Díaz',
        'idEdicion' => $edicion->id,
        'idEquipo' => $equipo->id,
        'idCategoria' => $categoria->id,
    ]);
    VallaMenosVencida::create([
        'nombre' => 'Lola Pérez',
        'idEdicion' => $edicion->id,
        'idEquipo' => $equipo->id,
        'idCategoria' => $categoria->id,
    ]);

    return $edicion;
}

it('lista el tema mitai-cup-2027 entre los temas disponibles', function () {
    expect(app(TemaEdicionService::class)->temasDisponibles())->toContain('mitai-cup-2027');
});

it('renderiza la home del tema mitai-cup-2027 con collage, sin marca de agua y con su css', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    // La entrada CSS del tema viaja en el @vite del head, justo después del CSS base.
    expect($espia->entradas[0])->toBe('resources/css/app.css')
        ->and($espia->entradas[1])->toBe('resources/css/temas/mitai-cup-2027.css')
        ->and($espia->entradas)->toContain('resources/js/welcome.js');

    // Fondo collage "racimos": los 14 recortes, aislado y sin la marca de agua del logo.
    expect($html)->toContain('class="mitai-fondo"')
        ->and($html)->toContain('aria-hidden="true"')
        ->and(substr_count($html, 'temas/mitai-cup-2027/collage/chico-'))->toBe(14)
        ->and($html)->not->toContain('class="tm-marca-agua"');

    // Capa visual de la home: cartel, selector, titular con subrayado naranja,
    // bajada nueva, chico recortado, buscador y accesos con los datos reales.
    expect($html)->toContain('class="cartel"')
        ->and($html)->toContain('class="logo-cartel"')
        ->and($html)->toContain('temas/mitai-cup-2027/logo-mitai-cup.webp')
        ->and($html)->toContain('temas/mitai-cup-2027/chico-remate.webp')
        ->and($html)->toContain('¿De qué')
        ->and($html)->toContain('class="swash"')
        ->and($html)->toContain('Elegí tu equipo y mirá sus partidos, resultados y posición.')
        ->and($html)->toContain('id="selector-edicion"')
        ->and($html)->toContain('id="idEdicion"')
        ->and($html)->toContain('id="seguir-equipo-bloque"')
        ->and($html)->toContain('id="seguir-equipo-buscador"')
        ->and($html)->toContain('Tigres')
        ->and($html)->toContain('O explorá todo el torneo')
        ->and($html)->toContain('Avisos por correo');

    // La chrome compartida conserva sus ganchos (navegación, tema, tab bar) y
    // marca los elementos de vidrio para el motor de liquid glass (T6).
    expect($html)->toContain('id="nav-principal"')
        ->and($html)->toContain('aria-label="Navegación principal"')
        ->and($html)->toContain('id="btn-tema"')
        ->and($html)->toContain('class="tabbar-movil')
        ->and($html)->toContain('data-vidrio="barra"')
        ->and($html)->toContain('data-vidrio="selector"')
        ->and($html)->toContain('data-vidrio="menu"')
        ->and($html)->toContain('data-vidrio="buscador"');

    // La lista de ediciones es una hoja casi opaca en ambos temas: no lleva el
    // motor de vidrio, cuyo tinte oscuro de panel dejaría las opciones casi
    // transparentes sobre el cartel.
    preg_match('/<ul id="lista-ediciones"[^>]*>/', $html, $listaEdiciones);
    expect($listaEdiciones[0] ?? '')->not->toBe('')
        ->and($listaEdiciones[0] ?? '')->not->toContain('data-vidrio');
});

it('mantiene la home actual con marca de agua cuando la edición no tiene tema', function () {
    $edicion = temaCup2027EdicionConEquipo(null);
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    expect($espia->entradas)->not->toContain('resources/css/temas/mitai-cup-2027.css')
        ->and($html)->toContain('class="tm-marca-agua"')
        ->and($html)->not->toContain('class="mitai-fondo"')
        ->and($html)->toContain('sin buscar nada');
});

it('aplica el tema solo a la edición que lo tiene elegido', function () {
    $conTema = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $sinTema = temaCup2027EdicionConEquipo(null);

    $htmlTema = $this->get(route('home', ['idEdicion' => $conTema->id]))->assertOk()->getContent();
    $htmlActual = $this->get(route('home', ['idEdicion' => $sinTema->id]))->assertOk()->getContent();

    expect($htmlTema)->toContain('class="mitai-fondo"')
        ->and($htmlTema)->not->toContain('class="tm-marca-agua"')
        ->and($htmlActual)->toContain('class="tm-marca-agua"')
        ->and($htmlActual)->not->toContain('class="mitai-fondo"');
});

// ---------------------------------------------------------------------------
// T4 (S2, S9): las páginas internas públicas también viven en el tema. Las
// vistas que necesitan atributos de vidrio se copiaron a
// resources/views/temas/mitai-cup-2027 con sus ganchos intactos; el resto se
// viste solo con el CSS del tema. Cada página conserva ids, formularios y
// enlaces del sitio, y la edición sin tema sigue mostrando la vista actual.
// ---------------------------------------------------------------------------

/** Verifica que la respuesta trajo la entrada CSS del tema y los textos/ganchos pedidos. */
function temaCup2027Espera(string $html, object $espia, array $ganchos): void
{
    expect($espia->entradas)->toContain('resources/css/temas/mitai-cup-2027.css');

    foreach ($ganchos as $gancho) {
        expect($html)->toContain($gancho);
    }
}

it('viste el fixture con la banda compacta, el buscador de vidrio y los chips del tema', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('fixture', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        // Ganchos del sitio que no se tocan.
        'id="fixture-compacto"',
        'id="fixture-panel-fecha"',
        'id="fixture-panel-categoria"',
        'id="fixture-panel-buscar"',
        'aria-label="Cambiar fecha"',
        'aria-label="Cambiar categoría"',
        'id="fixture-buscador-origen"',
        'x-data="crearPlanillaPublica()"',
        // Capa visual del tema.
        'class="fixture-chip"',
        'data-vidrio="capsula"',
        'data-vidrio="buscador"',
        'data-vidrio="panel"',
        'class="fixture-estructura',
    ]);

    // Los chips activos no llevan vidrio: mantienen la píldora sólida AA.
    expect($html)->not->toContain('data-vidrio="capsula" aria-current="page"');
});

it('viste la tabla de posiciones con la banda, los chips de vidrio y el tablero', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('tabla-posiciones', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'aria-label="Cambiar categoría"',
        'Posiciones del grupo seleccionado',
        'class="posiciones-tablero"',
        'class="posiciones-intro banda"',
        'banda-chico',
        'data-vidrio="capsula"',
    ]);
});

it('viste la tabla de goleadores con la banda del encabezado y los campos de vidrio', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('tabla-goleadores', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'id="form-categoria-goleadores"',
        'id="categoria-goleadores"',
        'id="orden-goleadores"',
        'id="buscador-goleadores"',
        'id="goleadores-compacto"',
        'id="resultados-goleadores"',
        'class="goleadores-intro banda banda--fila"',
        'banda-chico',
        'class="goleadores-campo" data-vidrio="selector"',
        'data-vidrio="buscador"',
        'data-vidrio="panel"',
    ]);
});

it('viste la tabla de vallas menos vencidas con la banda y los filtros de vidrio', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('tabla-vallas', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'id="filtro-vallas"',
        'id="categoria-vallas"',
        'id="buscador-equipos"',
        'id="sin-coincidencias"',
        'class="vallas-intro banda"',
        'banda-chico',
        'class="vallas-campo" data-vidrio="selector"',
        'class="vallas-buscador" data-vidrio="buscador"',
    ]);
});

it('viste las instancias finales con la banda y los selectores de vidrio', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('instancias-finales', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'id="finales-form"',
        'id="categoria"',
        'id="copa"',
        'id="fase"',
        'aria-label="Filtros de finales"',
        'x-data="crearPlanillaPublica()"',
        'class="finales-intro banda"',
        'banda-chico',
        '<summary data-vidrio="selector">Filtros',
        'class="finales-campo-control" data-vidrio="selector"',
        'data-vidrio="panel"',
    ]);
});

it('viste campeones y subcampeones con la banda, el selector de vidrio y las tarjetas', function (string $ruta) {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'aria-labelledby="copa-oro"',
        'class="campeones-selector-menu"',
        'class="campeones-intro banda banda--fila"',
        'banda-chico',
        '<summary data-vidrio="selector">',
        'class="campeones-selector-lista" data-vidrio="menu"',
        'class="campeones-contenido flex-1"',
    ]);
})->with(['campeones', 'subcampeones']);

it('viste los premios individuales con la banda, el selector de vidrio y las tarjetas', function (string $ruta, string $titulo) {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'id="premios-titulo"',
        $titulo,
        'class="campeones-intro banda banda--fila"',
        'banda-chico',
        '<summary data-vidrio="selector">',
        'class="campeones-selector-lista" data-vidrio="menu"',
        'class="premios-tablero"',
    ]);
})->with([
    ['goleadores', 'Premiados de cancha'],
    ['vallas', 'Arqueros destacados'],
]);

it('viste el diálogo de planilla pública con vidrio y conserva el modal del sitio', function () {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route('fixture', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'class="planilla-publica"',
        'aria-labelledby="planilla-publica-titulo"',
        'abrirPlanilla(url)',
        'class="planilla-publica__hoja" data-vidrio="panel"',
    ]);
});

it('viste las pantallas de acceso con el tema y conserva sus formularios', function (string $url, string $rutaAccion, array $ganchos) {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get($url)->assertOk()->getContent();

    temaCup2027Espera($html, $espia, array_merge($ganchos, ['action="'.route($rutaAccion).'"']));
})->with([
    'login' => ['/login', 'login', ['class="acceso ', 'id="email"', 'id="password"', 'name="_token"', 'Ingresar con Google']],
    'registro' => ['/register', 'register', ['class="acceso ', 'acceso--compacto', 'id="name"', 'id="email"', 'id="password"', 'id="password_confirmation"', 'id="terminos"']],
    'recuperar' => ['/forgot-password', 'password.request', ['class="acceso ', 'id="email"', 'name="_token"']],
]);

it('viste los documentos legales con el tema y conserva su índice y artículos', function (string $url, string $titulo) {
    $edicion = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $espia = temaCup2027EspiaVite();

    $html = $this->get($url)->assertOk()->getContent();

    temaCup2027Espera($html, $espia, [
        'class="legal"',
        'class="legal-cabecera"',
        $titulo,
        'aria-label="Documentos legales"',
        'class="legal-indice"',
        'class="legal-resumen"',
        'class="legal-articulo"',
        'ART. 01',
    ]);
})->with([
    'términos' => ['/terminos-y-condiciones', 'Términos y condiciones'],
    'privacidad' => ['/politica-de-privacidad', 'Política de privacidad'],
]);

it('sin tema, las páginas internas conservan el diseño actual sin la capa del tema', function (string $ruta, string $marca) {
    $conTema = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $sinTema = temaCup2027EdicionConEquipo(null);
    $espia = temaCup2027EspiaVite();

    $html = $this->get(route($ruta, ['idEdicion' => $sinTema->id]))->assertOk()->getContent();

    expect($espia->entradas)->not->toContain('resources/css/temas/mitai-cup-2027.css')
        ->and($html)->not->toContain('data-vidrio=')
        ->and($html)->not->toContain('banda-chico')
        ->and($html)->not->toContain('banda banda')
        ->and($html)->toContain($marca);
})->with([
    ['fixture', 'fixture-buscador-origen'],
    ['tabla-posiciones', '<h1>Tabla de posiciones</h1>'],
    ['tabla-goleadores', 'goleadores-contenido'],
    ['tabla-vallas', 'vallas-contenido'],
    ['instancias-finales', 'finales-intro'],
    ['campeones', 'campeones-intro'],
    ['subcampeones', 'subcampeones-pagina'],
    ['goleadores', 'premios-pagina'],
    ['vallas', 'premios-pagina'],
]);

it('sin tema, las pantallas de acceso y los legales siguen con el diseño actual', function (string $url, string $marca) {
    $conTema = temaCup2027EdicionConEquipo('mitai-cup-2027');
    $sinTema = temaCup2027EdicionConEquipo(null);
    $espia = temaCup2027EspiaVite();

    $html = $this->get($url)->assertOk()->getContent();

    expect($espia->entradas)->not->toContain('resources/css/temas/mitai-cup-2027.css')
        ->and($html)->not->toContain('data-vidrio=')
        ->and($html)->not->toContain('banda-chico')
        ->and($html)->toContain($marca);
})->with([
    'login' => ['/login', 'class="acceso '],
    'registro' => ['/register', 'id="terminos"'],
    'términos' => ['/terminos-y-condiciones', 'Términos y condiciones'],
    'privacidad' => ['/politica-de-privacidad', 'Política de privacidad'],
]);

it('muestra el buscador de equipo del tema aunque la edición todavía no tenga equipos', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Cup sin equipos', 'tema' => 'mitai-cup-2027']);
    temaCup2027EspiaVite();

    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    expect($html)->toContain('class="swash"')
        ->and($html)->toContain('id="seguir-equipo-bloque"')
        ->and($html)->toContain('id="seguir-equipo-buscador"')
        ->and($html)->toContain('Todavía no hay equipos cargados en esta edición.')
        ->and($html)->not->toContain('No encontramos equipos con ese nombre.');
});

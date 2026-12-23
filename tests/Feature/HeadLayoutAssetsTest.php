<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Fecha;
use App\Models\Grupo;
use App\Models\Partido;
use App\Models\User;

// Helpers con prefijo propio: las funciones de Pest son globales entre archivos
// del mismo run y no pueden redeclararse (convencion de FixtureExploradorVistaTest).
function headAssetsContexto(): array
{
    $edicion = Edicion::create(['nombre' => 'Edicion Head Assets']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 14']);
    $grupo = Grupo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Grupo A']);
    $fecha = Fecha::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Fecha Head Assets',
    ]);

    return compact('edicion', 'categoria', 'grupo', 'fecha');
}

function headAssetsPartido(array $contexto): Partido
{
    $equipoLocal = Equipo::create([
        'idCategoria' => $contexto['categoria']->id,
        'idEdicion' => $contexto['edicion']->id,
        'nombre' => 'Leones del Norte',
        'foto' => 'local.png',
    ]);
    $equipoVisitante = Equipo::create([
        'idCategoria' => $contexto['categoria']->id,
        'idEdicion' => $contexto['edicion']->id,
        'nombre' => 'Tigres del Sur',
        'foto' => 'visita.png',
    ]);

    foreach ([$equipoLocal, $equipoVisitante] as $equipo) {
        EquipoEdicion::create([
            'idEdicion' => $contexto['edicion']->id,
            'idEquipo' => $equipo->id,
            'idCategoria' => $contexto['categoria']->id,
        ]);
    }

    return Partido::create([
        'idCategoria' => $contexto['categoria']->id,
        'idFechas' => $contexto['fecha']->id,
        'idEquipoLocal' => $equipoLocal->id,
        'idEquipoVisitante' => $equipoVisitante->id,
        'idGrupo' => $contexto['grupo']->id,
        'idEdicion' => $contexto['edicion']->id,
        'golesEquipoLocal' => null,
        'golesEquipoVisitante' => null,
        'horario_datetime' => now()->addDay()->format('Y-m-d H:i:s'),
        'cancha' => 1,
        'jugado' => 0,
    ]);
}

function headAssetsAdmin(): User
{
    return User::factory()->create([
        'rol' => 'admin',
        'email_verified_at' => now(),
    ]);
}

it('no precarga el hero en home y omite SweetAlert2', function () {
    headAssetsContexto();

    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->not->toMatch('/<link rel="preload"[^>]*fondo_en_cancha\.webp/')
        ->and($html)->not->toContain('sweetalert2@11');
});

it('no precarga el hero en fixture y omite SweetAlert2', function () {
    $contexto = headAssetsContexto();
    headAssetsPartido($contexto);

    $html = $this->get(route('fixture', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
    ]))->assertOk()->getContent();

    expect($html)->not->toMatch('/<link rel="preload"[^>]*fondo_en_cancha\.webp/')
        ->and($html)->not->toContain('sweetalert2@11');
});

it('omite la precarga del hero y registra el service worker en campeones', function () {
    $contexto = headAssetsContexto();

    $html = $this->get(route('campeones', ['idEdicion' => $contexto['edicion']->id]))->assertOk()->getContent();

    expect($html)->not->toMatch('/<link rel="preload"[^>]*fondo_en_cancha\.webp/')
        ->and($html)->toContain("serviceWorker.register('/sw.js?v=".substr(md5_file(public_path('sw.js')), 0, 8)."'");
});

it('carga SweetAlert2 y admin JS en Panel admin sin welcome ni service worker', function () {
    $admin = headAssetsAdmin();
    $contexto = headAssetsContexto();
    headAssetsPartido($contexto);

    $html = $this->actingAs($admin)
        ->get(route('admin', ['idEdicion' => $contexto['edicion']->id]))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('sweetalert2@11');
    // Cubre dev server (public/hot) y build hasheado sin acoplarse al hash.
    expect($html)->toMatch('/(resources\/js\/admin\/admin\.js|build\/assets\/admin-[A-Za-z0-9_-]+\.js)/')
        ->and($html)->not->toMatch('/(resources\/js\/welcome\.js|build\/assets\/welcome-[A-Za-z0-9_-]+\.js)/')
        ->and($html)->not->toMatch('/<link rel="preload"[^>]*fondo_en_cancha\.webp/')
        ->and($html)->not->toContain('serviceWorker.register(');
});

it('usa la barra de estado opaca de ios para que el sistema no difumine el header', function () {
    // Since iOS 26.1 a Home Screen app with black-translucent gets a system blur over the top of
    // the page that CSS cannot remove; the default style draws an opaque bar tinted by theme-color.
    $html = $this->get(route('home'))->getContent();
    $tema = file_get_contents(resource_path('js/tema.js'));

    expect($html)->toContain('<meta name="apple-mobile-web-app-status-bar-style" content="default">')
        ->not->toContain('black-translucent')
        ->and($tema)->toContain('meta[name="theme-color"]');
});

it('ningún intermediario guarda el service worker: retendría la versión vieja de la app', function () {
    preg_match('/<FilesMatch "\^sw\\\\\.js\$">(.*?)<\/FilesMatch>/s', file_get_contents(public_path('.htaccess')), $regla, PREG_OFFSET_CAPTURE);

    expect($regla[1][0] ?? '')->toContain('no-store')
        // Va después de la regla general de archivos: gana la última.
        ->and($regla[0][1])->toBeGreaterThan(strpos(file_get_contents(public_path('.htaccess')), 'immutable'));
});

<?php

// Tema `color-del-equipo` (Liquid Glass): se elige por edición, como los demás
// temas, y conserva rutas, filtros y formularios del sitio.

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Goleador;
use App\Services\TemaEdicionService;

function colorEquipoEdicion(?string $tema = 'color-del-equipo'): Edicion
{
    $edicion = Edicion::create(['nombre' => '21° Edición', 'jugadores_por_planilla' => 18, 'tema' => $tema]);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Categoría 2015']);
    $equipo = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Tigres </script>',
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

    return $edicion;
}

it('ofrece el tema color-del-equipo en el panel', function () {
    expect(app(TemaEdicionService::class)->temasDisponibles())->toContain('color-del-equipo');
});

it('pregunta el equipo en el inicio y entrega la lista para elegirlo', function () {
    $edicion = colorEquipoEdicion();

    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))
        ->assertOk()
        ->assertSee('¿De qué equipo sos?')
        ->assertSee('id="ce-elegir"', false)
        ->getContent();

    // Los nombres los carga la gente (el modelo los capitaliza): no pueden cerrar el bloque de datos.
    preg_match('/<script[^>]*id="ce-equipos"[^>]*>(.*?)<\/script>/s', $html, $datos);
    expect(json_decode($datos[1], true)[0])->toMatchArray(['nombre' => 'Tigres </Script>', 'foto' => 'tigres.png']);
});

it('viste cada página pública con una sola navegación y marca la sección actual', function (string $ruta, string $titulo, ?string $pestana) {
    $edicion = colorEquipoEdicion();

    $html = $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    expect(substr_count($html, 'id="nav-principal"'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toMatch('/<h1[^>]*>\s*'.preg_quote($titulo, '/').'/u')
        ->and($html)->toContain('id="btn-tema"')
        ->and($html)->toContain('id="ce-opaco"');

    preg_match('/<nav[^>]*class="[^"]*ce-pestanas.*?<\/nav>/s', $html, $barra);
    expect(substr_count($barra[0], 'aria-current="page"'))->toBe(1)
        ->and($barra[0])->toMatch('/aria-current="page"[^>]*>(?:(?!<\/a>).)*'.preg_quote($pestana ?? $titulo, '/').'/su');
})->with([
    'partidos' => ['fixture', 'Partidos', null],
    'posiciones' => ['tabla-posiciones', 'Posiciones', null],
    'goleadores' => ['tabla-goleadores', 'Goleadores', null],
    'vallas' => ['tabla-vallas', 'Vallas', 'Vallas menos vencidas'],
    'finales' => ['instancias-finales', 'Finales', null],
    'campeones' => ['campeones', 'Campeones', null],
    'subcampeones' => ['subcampeones', 'Subcampeones', null],
    'goleadores premiados' => ['goleadores', 'Goleadores', 'Goleadores premiados'],
    'vallas premiadas' => ['vallas', 'Vallas', 'Vallas premiadas'],
]);

it('conserva los nombres de los filtros del sitio', function (string $ruta, array $campos) {
    $edicion = colorEquipoEdicion();
    $respuesta = $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk();

    foreach ($campos as $campo) {
        $respuesta->assertSee('name="'.$campo.'"', false);
    }
})->with([
    'partidos' => ['fixture', ['equipo', 'idEdicion']],
    'goleadores' => ['tabla-goleadores', ['search_value', 'sort']],
    'finales' => ['instancias-finales', ['copa', 'fase']],
]);

it('conserva los formularios de acceso y los documentos legales', function () {
    $edicion = colorEquipoEdicion();

    $this->get(route('login', ['idEdicion' => $edicion->id]))->assertOk()
        ->assertSee('name="email"', false)->assertSee('name="password"', false);
    $this->get(route('terminos', ['idEdicion' => $edicion->id]))->assertOk()
        ->assertSee('id="nav-principal"', false)->assertSee('Términos y condiciones');
});

it('no cambia las ediciones que usan otro diseño', function (?string $tema) {
    $edicion = colorEquipoEdicion($tema);

    foreach (['home', 'fixture', 'tabla-posiciones', 'tabla-goleadores'] as $ruta) {
        $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk()->assertDontSee('ce-vidrio', false);
    }
})->with([null, 'mitai-cup-2027']);

it('no usa vidrio en las superficies de contenido y respeta las preferencias de accesibilidad', function () {
    $css = file_get_contents(resource_path('css/temas/color-del-equipo.css'));

    expect($css)->toContain('prefers-reduced-transparency: reduce')
        ->and($css)->toContain('prefers-contrast: more')
        ->and($css)->toContain('prefers-reduced-motion')
        ->and($css)->toContain('.ce-lista, .ce-tarjeta, .ce-copa, .ce-fase, .ce-vacio, .ce-aviso { border-radius: var(--ce-r); background: var(--ce-sup); }');
});

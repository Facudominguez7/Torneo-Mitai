<?php

// Diseño público único `Color del equipo`: todas las ediciones y páginas
// públicas lo usan por defecto, sin selector ni mecanismo de temas.

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Goleador;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function colorEquipoEdicion(): Edicion
{
    $edicion = Edicion::create(['nombre' => '21° Edición', 'jugadores_por_planilla' => 18]);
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

it('visita cada página pública con una sola navegación y marca la sección actual', function (string $ruta, string $titulo, ?string $pestana) {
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

it('carga publico.css en una página pública y no en el panel', function () {
    $edicion = colorEquipoEdicion();
    $admin = User::factory()->create(['rol' => 'admin', 'email_verified_at' => now()]);

    $publica = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();
    expect($publica)->toMatch('/(resources\/css\/publico\.css|build\/assets\/publico-[A-Za-z0-9_-]+\.css)/');

    $panel = $this->actingAs($admin)->get(route('admin', ['idEdicion' => $edicion->id]))->assertOk()->getContent();
    expect($panel)->not->toMatch('/(resources\/css\/publico\.css|build\/assets\/publico-[A-Za-z0-9_-]+\.css)/');
});

it('muestra el mismo diseño en todas las ediciones aunque la columna tema tenga otro valor', function () {
    $porDefecto = colorEquipoEdicion();
    $heredada = colorEquipoEdicion();
    DB::table('ediciones')->where('id', $heredada->id)->update(['tema' => 'mitai-cup-2027']);

    foreach ([$porDefecto, $heredada] as $edicion) {
        foreach (['home', 'fixture', 'tabla-posiciones', 'tabla-goleadores'] as $ruta) {
            $html = $this->get(route($ruta, ['idEdicion' => $edicion->id]))->assertOk()->getContent();

            expect($html)->toContain('id="nav-principal"')
                ->and($html)->toContain('ce-pestanas')
                ->and($html)->not->toContain('temas/mitai-cup-2027')
                ->and($html)->not->toContain('mitai-cup-2027.css');
        }

        $this->get(route('home', ['idEdicion' => $edicion->id]))
            ->assertOk()
            ->assertSee('¿De qué equipo sos?');
    }
});

it('el formulario de edición ya no ofrece el campo tema', function () {
    $admin = User::factory()->create(['rol' => 'admin', 'email_verified_at' => now()]);
    $edicion = Edicion::create(['nombre' => 'Edición sin tema', 'jugadores_por_planilla' => 18]);

    foreach ([route('edicion.create'), route('edicion.edit', $edicion)] as $url) {
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertSee('name="nombre"', false)
            ->assertDontSee('name="tema"', false);
    }
});

it('no usa vidrio en las superficies de contenido y respeta las preferencias de accesibilidad', function () {
    $css = file_get_contents(resource_path('css/publico.css'));

    expect($css)->toContain('prefers-reduced-transparency: reduce')
        ->and($css)->toContain('prefers-contrast: more')
        ->and($css)->toContain('prefers-reduced-motion')
        ->and($css)->toContain('.ce-lista, .ce-tarjeta, .ce-copa, .ce-fase, .ce-vacio, .ce-aviso { border-radius: var(--ce-r); background: var(--ce-sup); }');
});

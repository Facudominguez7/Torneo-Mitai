<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\Jugador;
use App\Models\TablaGoleador;

function crearContextoUrlFiltros(): array
{
    $edicion = Edicion::create([
        'nombre' => 'Edición Test URL Filtros',
    ]);

    $categoria = Categoria::create([
        'idEdicion' => $edicion->id,
        'nombreCategoria' => 'Sub 16',
    ]);

    $otraCategoria = Categoria::create([
        'idEdicion' => $edicion->id,
        'nombreCategoria' => 'Sub 18',
    ]);

    $equipo = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Mitai Blanco',
        'foto' => 'escudo.png',
    ]);

    $equipoOtraCategoria = Equipo::create([
        'idCategoria' => $otraCategoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Mitai Negro',
        'foto' => 'escudo.png',
    ]);

    return compact('edicion', 'categoria', 'otraCategoria', 'equipo', 'equipoOtraCategoria');
}

function crearGoleadorUrlFiltros(array $contexto, int $dni, string $nombre, string $apellido, int $goles, ?int $idCategoria = null): void
{
    Jugador::create([
        'dni' => $dni,
        'nombre' => $nombre,
        'apellido' => $apellido,
        'goles_totales' => $goles,
        'partidos_totales' => 1,
    ]);

    TablaGoleador::create([
        'idEquipo' => $idCategoria === $contexto['otraCategoria']->id
            ? $contexto['equipoOtraCategoria']->id
            : $contexto['equipo']->id,
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $idCategoria ?? $contexto['categoria']->id,
        'dni_jugador' => $dni,
        'cantidadGoles' => $goles,
    ]);
}

function xpathGoleadoresUrlFiltros(string $html): DOMXPath
{
    $documento = new DOMDocument;
    @$documento->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($documento);
}

it('responde 200 con query string directo sin sesion previa y muestra el goleador', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300001, 'Tomas', 'Ibarra', 12);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
    ]));

    $response->assertOk()
        ->assertSee('Ibarra Tomas')
        ->assertSee($contexto['edicion']->nombre);
});

it('el formulario de orden preserva la busqueda y la edicion', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300002, 'Bruno', 'Diaz', 9);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'search_value' => 'diaz',
    ]));

    $response->assertOk()
        ->assertSee('Diaz Bruno')
        ->assertSee('name="search_value" value="diaz"', false)
        ->assertSee('value="'.$contexto['edicion']->id.'"', false)
        ->assertSee('name="sort"', false);
});

it('el request ajax con filtros en la query devuelve el parcial sin html completo', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300003, 'Nico', 'Sosa', 7);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSee('Sosa Nico')
        ->assertDontSee('<html', false);
});

it('el filtro idCategoria de la url excluye goleadores de otra categoria', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300004, 'Alan', 'Rojas', 5);
    crearGoleadorUrlFiltros($contexto, 300005, 'Pedro', 'Vuoso', 4, $contexto['otraCategoria']->id);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
    ]));

    $response->assertOk()
        ->assertSee('Rojas Alan')
        ->assertDontSee('Vuoso Pedro');
});

it('la url gana sobre filtros viejos guardados en sesion', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300006, 'Lucia', 'Benitez', 6);
    crearGoleadorUrlFiltros($contexto, 300007, 'Mora', 'Cabrera', 3, $contexto['otraCategoria']->id);

    // Sesión contaminada con la clave del patrón PRG que este change eliminó:
    // apunta a otra categoría y a una página inexistente.
    $response = $this->withSession(['tabla_goleadores_filtros' => [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['otraCategoria']->id,
        'search_value' => 'cabrera',
        'page' => 99,
    ]])->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
    ]));

    $response->assertOk()
        ->assertSee('Benitez Lucia')
        ->assertDontSee('Cabrera Mora');
});

it('el estado vacio por busqueda menciona el termino escapado y ofrece limpiar sin perder filtros', function () {
    $contexto = crearContextoUrlFiltros();

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
        'search_value' => '<b>Zurdo</b>',
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSee('No encontramos goleadores para «&lt;b&gt;Zurdo&lt;/b&gt;».', false)
        ->assertSee('&lt;b&gt;Zurdo&lt;/b&gt;', false)
        ->assertDontSee('<b>Zurdo</b>', false)
        ->assertSee('Limpiar búsqueda');
});

it('el estado vacio sin busqueda mantiene el mensaje generico sin accion de limpiar', function () {
    $contexto = crearContextoUrlFiltros();

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSee('Todavía no hay goleadores cargados para esta selección.')
        ->assertDontSee('No encontramos goleadores')
        ->assertDontSee('Limpiar búsqueda');
});

it('el ranking canonico en pagina 1 ordena por goles de mayor a menor con posiciones globales', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300021, 'Uno', 'Alvarez', 12);
    crearGoleadorUrlFiltros($contexto, 300022, 'Dos', 'Bianchi', 9);
    crearGoleadorUrlFiltros($contexto, 300023, 'Tres', 'Costa', 7);
    crearGoleadorUrlFiltros($contexto, 300024, 'Cuatro', 'Duarte', 5);
    crearGoleadorUrlFiltros($contexto, 300025, 'Cinco', 'Echenique', 3);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSee('<ol class="ce-lista" start="1">', false)
        ->assertSeeInOrder(['Alvarez Uno', 'Bianchi Dos', 'Costa Tres', 'Duarte Cuatro', 'Echenique Cinco']);

    $xpath = xpathGoleadoresUrlFiltros($response->getContent());
    $filas = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " ce-goleador ")]');
    expect($filas->length)->toBe(5);

    foreach ([1 => 'Alvarez Uno', 2 => 'Bianchi Dos', 3 => 'Costa Tres', 4 => 'Duarte Cuatro', 5 => 'Echenique Cinco'] as $posicion => $nombre) {
        $fila = $filas->item($posicion - 1);
        expect(trim($xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " ce-orden ")]', $fila)->item(0)->textContent))->toBe((string) $posicion)
            ->and(trim($xpath->query('.//strong', $fila)->item(0)->textContent))->toBe($nombre);
    }
});

it('presenta el ranking con controles de orden y busqueda', function () {
    $contexto = crearContextoUrlFiltros();
    crearGoleadorUrlFiltros($contexto, 300071, 'Uno', 'Alvarez', 12);
    crearGoleadorUrlFiltros($contexto, 300072, 'Dos', 'Bianchi', 9);
    crearGoleadorUrlFiltros($contexto, 300073, 'Tres', 'Costa', 7);
    crearGoleadorUrlFiltros($contexto, 300074, 'Cuatro', 'Duarte', 5);

    $response = $this->get(route('tabla-goleadores', ['idEdicion' => $contexto['edicion']->id]));

    $response->assertOk()
        ->assertSee('Goleadores')
        ->assertSee('id="ce-goleadores-filtros"', false)
        ->assertSee('name="search_value"', false)
        ->assertSee('name="sort"', false)
        ->assertSee('value="goles" selected', false);

    $xpath = xpathGoleadoresUrlFiltros($response->getContent());
    expect($xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " ce-goleador ")]')->length)->toBe(4);
});

it('un orden alternativo muestra todas las filas ordenadas por apellido', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300031, 'Uno', 'Zubiri', 12);
    crearGoleadorUrlFiltros($contexto, 300032, 'Dos', 'Alvarez', 9);
    crearGoleadorUrlFiltros($contexto, 300033, 'Tres', 'Costa', 7);
    crearGoleadorUrlFiltros($contexto, 300034, 'Cuatro', 'Duarte', 5);

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'sort' => 'nombre',
        'dir' => 'asc',
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSeeInOrder(['Alvarez Dos', 'Costa Tres', 'Duarte Cuatro', 'Zubiri Uno'])
        ->assertDontSee('data-zona="podio"', false);

    $xpath = xpathGoleadoresUrlFiltros($response->getContent());
    $filas = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " ce-goleador ")]');

    expect($filas->length)->toBe(4)
        ->and(trim($xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " ce-orden ")]', $filas->item(0))->item(0)->textContent))->toBe('1')
        ->and(trim($xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " ce-orden ")]', $filas->item(3))->item(0)->textContent))->toBe('4');
});

it('la pagina dos del ranking conserva el offset global', function () {
    $contexto = crearContextoUrlFiltros();

    for ($i = 1; $i <= 31; $i++) {
        crearGoleadorUrlFiltros($contexto, 310000 + $i, 'Jugador'.$i, 'Goleador', 40 - $i);
    }

    $response = $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
        'sort' => 'goles',
        'dir' => 'desc',
        'page' => 2,
    ]), ['X-Requested-With' => 'XMLHttpRequest']);

    $response->assertOk()
        ->assertSee('<ol class="ce-lista" start="31">', false)
        ->assertSee('Goleador Jugador31')
        ->assertSee('Página 2 de 2')
        ->assertSee('Anterior');

    $xpath = xpathGoleadoresUrlFiltros($response->getContent());
    $filas = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " ce-goleador ")]');
    expect($filas->length)->toBe(1)
        ->and(trim($xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " ce-orden ")]', $filas->item(0))->item(0)->textContent))->toBe('31');
});

it('publica los controles del listado sin duplicar los filtros', function () {
    $contexto = crearContextoUrlFiltros();

    $response = $this->get(route('tabla-goleadores', ['idEdicion' => $contexto['edicion']->id]));

    $response->assertOk()
        ->assertSee('id="ce-goleadores-filtros"', false)
        ->assertSee('id="ce-goleadores-resultados"', false)
        ->assertSee('id="ce-goleadores-estado"', false);

    expect(substr_count($response->getContent(), 'name="search_value"'))->toBe(1)
        ->and(substr_count($response->getContent(), 'name="sort"'))->toBe(1);
});

it('usa la misma lupa que el fixture en el buscador', function () {
    $contexto = crearContextoUrlFiltros();

    $goleadores = $this->get(route('tabla-goleadores', ['idEdicion' => $contexto['edicion']->id]))
        ->assertOk()
        ->assertSee('<circle cx="10.5" cy="10.5" r="6.5"', false)
        ->assertSee('<path d="m15.5 15.5 4.7 4.7"', false);

    $this->get(route('fixture', ['idEdicion' => $contexto['edicion']->id]))
        ->assertOk()
        ->assertSee('<circle cx="10.5" cy="10.5" r="6.5"', false)
        ->assertSee('<path d="m15.5 15.5 4.7 4.7"', false);
});

it('la pagina completa publica los estados de carga y error del listado', function () {
    $contexto = crearContextoUrlFiltros();

    crearGoleadorUrlFiltros($contexto, 300041, 'Sole', 'Fontan', 2);

    $this->get(route('tabla-goleadores', [
        'idEdicion' => $contexto['edicion']->id,
    ]))->assertOk()
        ->assertSee('aria-busy="false"', false)
        ->assertSee('role="status"', false)
        ->assertSee('id="ce-goleadores-estado"', false);

    $js = file_get_contents(resource_path('js/publico/listados.js'));

    expect($js)->toContain("resultados.setAttribute('aria-busy', 'true')")
        ->toContain('No pudimos actualizar el listado')
        ->toContain('estado.hidden = false');
});

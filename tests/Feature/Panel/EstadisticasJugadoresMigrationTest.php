<?php

// Feature tests for the Estadisticas de jugadores module migration onto the
// shared x-ui.* components (T8a, panel-admin-redesign). The controller is
// untouched: this only re-skins the existing KPI counters, the per-edicion
// counts, the edicion + busqueda filters, the expandable per-edicion detail
// rows (kept with their original ids/JS hook) and pagination.

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Fecha;
use App\Models\Grupo;
use App\Models\Jugador;
use App\Models\ListaBuenaFe;
use App\Models\Partido;
use App\Models\PlanillaJugador;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

function crearAdminEstadisticasJugadoresMigration(): User
{
    return User::factory()->create([
        'rol' => 'admin',
        'email_verified_at' => now(),
    ]);
}

function crearContextoEstadisticasJugadoresMigration(array $atributos = []): array
{
    $edicion = Edicion::create(['nombre' => $atributos['nombreEdicion'] ?? 'Edicion Estadisticas Migration']);
    $categoria = Categoria::create([
        'idEdicion' => $edicion->id,
        'nombreCategoria' => $atributos['nombreCategoria'] ?? 'Sub 15 Migration',
    ]);
    $equipo = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => $atributos['nombreEquipo'] ?? 'Mitai Verde',
        'foto' => 'escudo.png',
    ]);
    EquipoEdicion::create([
        'idEdicion' => $edicion->id,
        'idEquipo' => $equipo->id,
        'idCategoria' => $categoria->id,
    ]);

    $equipoRival = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => ($atributos['nombreEquipo'] ?? 'Mitai Verde').' Rival',
        'foto' => 'escudo.png',
    ]);
    EquipoEdicion::create([
        'idEdicion' => $edicion->id,
        'idEquipo' => $equipoRival->id,
        'idCategoria' => $categoria->id,
    ]);

    $fecha = Fecha::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Fecha Migration',
    ]);
    $grupo = Grupo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Grupo Migration',
    ]);

    return compact('edicion', 'categoria', 'equipo', 'equipoRival', 'fecha', 'grupo');
}

function crearJugadorActivoEstadisticasMigration(array $contexto, string $dni, string $nombre, string $apellido): Jugador
{
    $jugador = Jugador::create([
        'dni' => $dni,
        'nombre' => $nombre,
        'apellido' => $apellido,
    ]);

    ListaBuenaFe::create([
        'dni_jugador' => $dni,
        'idEquipo' => $contexto['equipo']->id,
        'idEdicion' => $contexto['edicion']->id,
        'idCategoria' => $contexto['categoria']->id,
        'fecha_nacimiento' => '2013-05-10',
        'fecha_alta' => now()->subDays(3),
        'activo' => true,
    ]);

    return $jugador;
}

// Crea un partido efectivamente disputado (#202) y la línea de planilla del
// jugador en ese partido: la asistencia solo cuenta si el partido se jugó de
// verdad y no fue adjudicado por «No vino».
function crearPartidoJugadoEstadisticasMigration(array $contexto, string $dni, int $goles = 0, int $tarjetasRojas = 0, string $horario = '2026-06-01 09:00:00'): void
{
    $partido = Partido::create([
        'idCategoria' => $contexto['categoria']->id,
        'idFechas' => $contexto['fecha']->id,
        'idEquipoLocal' => $contexto['equipo']->id,
        'idEquipoVisitante' => $contexto['equipoRival']->id,
        'idGrupo' => $contexto['grupo']->id,
        'idEdicion' => $contexto['edicion']->id,
        'golesEquipoLocal' => 1,
        'golesEquipoVisitante' => 0,
        'cancha' => 1,
        'jugado' => 1,
        'horario_datetime' => $horario,
    ]);

    PlanillaJugador::create([
        'dni_jugador' => $dni,
        'idEdicion' => $contexto['edicion']->id,
        'idEquipo' => $contexto['equipo']->id,
        'idCategoria' => $contexto['categoria']->id,
        'partido_id' => $partido->id,
        'partido_type' => Partido::class,
        'asistio' => true,
        'goles' => $goles,
        'tarjeta_roja' => $tarjetasRojas,
    ]);
}

// Carga $cantidad partidos jugados (asistio=true) para el mismo jugador, cada
// uno en un partido distinto (hay un unique de dni_jugador+partido_id
// +partido_type), para poder empujar su conteo de participaciones por encima
// del umbral de 5.
function crearVariosPartidosJugadosEstadisticasMigration(array $contexto, string $dni, int $cantidad): void
{
    foreach (range(1, $cantidad) as $numero) {
        crearPartidoJugadoEstadisticasMigration($contexto, $dni);
    }
}

it('cuenta chicos distintos de toda la edición en las últimas jornadas jugadas', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $primera = crearContextoEstadisticasJugadoresMigration();
    $segunda = crearContextoEstadisticasJugadoresMigration(['nombreEdicion' => 'Otra edición']);
    $otraCategoria = $primera;
    $otraCategoria['categoria'] = Categoria::create([
        'idEdicion' => $primera['edicion']->id,
        'nombreCategoria' => 'Otra categoría',
    ]);

    foreach (['41000401', '41000402', '41000403', '41000404', '41000405'] as $dni) {
        Jugador::create(['dni' => $dni, 'nombre' => 'Jugador', 'apellido' => 'Prueba']);
    }

    crearPartidoJugadoEstadisticasMigration($primera, '41000401', horario: '2026-06-06 09:00:00');
    crearPartidoJugadoEstadisticasMigration($otraCategoria, '41000401', horario: '2026-06-05 09:00:00');
    crearPartidoJugadoEstadisticasMigration($otraCategoria, '41000402', horario: '2026-06-06 10:00:00');
    crearPartidoJugadoEstadisticasMigration($primera, '41000403', horario: '2026-06-04 09:00:00');
    crearPartidoJugadoEstadisticasMigration($primera, '41000404', horario: '2026-06-06 11:00:00');
    PlanillaJugador::where('dni_jugador', '41000404')->update(['asistio' => false]);
    crearPartidoJugadoEstadisticasMigration($segunda, '41000405', horario: '2026-06-06 09:00:00');

    $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $primera['edicion']->id,
        'idCategoria' => $primera['categoria']->id,
        'jornadas' => 2,
    ]))->assertOk()
        ->assertViewHas('asistenciaReciente', ['jornadas' => 2, 'jugadores' => 2]);
});

it('muestra las tarjetas kpi que ya calcula el controlador con los valores reales', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();

    // Tres jugadores activos con conteos de participaciones reales distintos
    // entre sí y a los dos lados del umbral de 5, para que total (3),
    // menos_de_umbral (1) y umbral_o_mas (2) sean tres valores distinguibles entre
    // ellos: una clave equivocada o un contador cambiado en el markup no
    // puede pasar inadvertido si los tres números son distintos (revisión
    // R3-kpi-valores). El umbral es 5 o más desde la issue #202.
    crearJugadorActivoEstadisticasMigration($contexto, '41000001', 'Mateo', 'Duarte');
    crearVariosPartidosJugadosEstadisticasMigration($contexto, '41000001', 2);

    crearJugadorActivoEstadisticasMigration($contexto, '41000002', 'Bruno', 'Sosa');
    crearVariosPartidosJugadosEstadisticasMigration($contexto, '41000002', 6);

    crearJugadorActivoEstadisticasMigration($contexto, '41000003', 'Lucas', 'Cabrera');
    crearVariosPartidosJugadosEstadisticasMigration($contexto, '41000003', 7);

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
    ]));

    $response->assertOk()->assertSee('Estadísticas de jugadores');

    $contenido = $response->getContent();

    // Cada valor atado a su propia etiqueta con una regex, no solo la
    // presencia de la etiqueta estática.
    expect($contenido)->toMatch('/<span class="text-2xl font-bold text-pa-tinta">3<\/span>\s*<p[^>]*>Jugadores activos<\/p>/');
    expect($contenido)->toMatch('/<span class="text-2xl font-bold text-amber-600">1<\/span>\s*<p[^>]*>Menos de 5<\/p>/');
    expect($contenido)->toMatch('/<span class="text-2xl font-bold text-pa-exito">2<\/span>\s*<p[^>]*>5 o más<\/p>/');
});

it('conserva el filtro de edicion y la busqueda por nombre apellido o dni', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    crearJugadorActivoEstadisticasMigration($contexto, '41000010', 'Bruno', 'Sosa');
    crearPartidoJugadoEstadisticasMigration($contexto, '41000010', 1);

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
        'busqueda' => 'sosa',
    ]));

    $response->assertOk()
        ->assertSee('id="idEdicion"', false)
        ->assertSee('name="busqueda"', false)
        ->assertSee('value="sosa"', false)
        ->assertSee('Sosa, Bruno')
        ->assertSee('DNI: 41000010');
});

it('conserva el detalle por edicion con sus ids y el hook de js', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    crearJugadorActivoEstadisticasMigration($contexto, '41000020', 'Lucas', 'Cabrera');
    crearPartidoJugadoEstadisticasMigration($contexto, '41000020', 2);

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
    ]));

    $response->assertOk()
        ->assertSee('id="detalles-41000020"', false)
        ->assertSee('id="icon-41000020"', false)
        ->assertSee("toggleDetalles('detalles-41000020')", false)
        ->assertSee('function toggleDetalles(id)', false)
        ->assertSee($contexto['edicion']->nombre);
});

it('conserva el conteo por edicion como chip navegable', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    crearJugadorActivoEstadisticasMigration($contexto, '41000030', 'Santino', 'Ortiz');
    crearPartidoJugadoEstadisticasMigration($contexto, '41000030', 0);

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
    ]));

    $hrefEdicionActiva = e(route('estadisticas-jugadores', ['idEdicion' => $contexto['edicion']->id, 'vista' => 'jugadores']));

    $response->assertOk()
        ->assertSee($hrefEdicionActiva, false)
        ->assertSee($contexto['edicion']->nombre);

    // aria-current="page" atado al <a> del chip de la edición activa, no a
    // cualquier otro elemento de la página que también lo emita (revisión
    // R3-aria-current-ambiguo).
    expect($response->getContent())->toMatch('/<a href="'.preg_quote($hrefEdicionActiva, '/').'"\s+aria-current="page"/');
});

it('renderiza el estado vacio especifico de busqueda sin resultados', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
        'busqueda' => 'Inexistente',
    ]));

    $response->assertOk()
        ->assertSee('No se encontraron jugadores')
        ->assertSee('No hay jugadores que coincidan con la búsqueda "Inexistente".', false);
});

it('conserva la paginacion existente con el link a la pagina dos y el filtro en su query string', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();

    // 25 jugadores activos son más de una página (paginate(20) en el
    // controlador): tiene que existir un link a la página 2. Se agrega
    // además una búsqueda que matchea a los 25 (por apellido), para probar
    // que el link de paginación conserva el filtro en su query string, no
    // solo la palabra "Mostrando" que igual aparece con una sola página
    // (revisión R3-paginacion-debil).
    foreach (range(1, 25) as $i) {
        $dni = (string) (41100000 + $i);
        crearJugadorActivoEstadisticasMigration($contexto, $dni, 'Jugador'.$i, 'Comun');
        crearPartidoJugadoEstadisticasMigration($contexto, $dni, 1);
    }

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'vista' => 'jugadores',
        'idEdicion' => $contexto['edicion']->id,
        'busqueda' => 'Comun',
    ]));

    $response->assertOk()->assertSee('Mostrando');

    $contenido = $response->getContent();

    preg_match('/<a[^>]*href="([^"]*page=2[^"]*)"/', $contenido, $coincidencias);

    expect($coincidencias[1] ?? null)->not->toBeNull()
        ->and(html_entity_decode($coincidencias[1] ?? ''))
        ->toContain('idEdicion='.$contexto['edicion']->id)
        ->toContain('busqueda=Comun');
});

it('consulta separada lista las jornadas reales incluidas desduplicadas y en orden descendente', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    $otraCategoria = $contexto;
    $otraCategoria['categoria'] = Categoria::create([
        'idEdicion' => $contexto['edicion']->id,
        'nombreCategoria' => 'Otra categoría',
    ]);

    Jugador::create(['dni' => '41000441', 'nombre' => 'Ángel', 'apellido' => 'Domínguez']);
    Jugador::create(['dni' => '41000442', 'nombre' => 'Bruno', 'apellido' => 'López']);

    // Dos partidos el mismo día en categorías distintas: es una sola jornada.
    crearPartidoJugadoEstadisticasMigration($contexto, '41000441', horario: '2026-06-06 09:00:00');
    crearPartidoJugadoEstadisticasMigration($otraCategoria, '41000441', horario: '2026-06-06 16:00:00');
    // Un día dentro del alcance de las últimas 2 jornadas y otro fuera.
    crearPartidoJugadoEstadisticasMigration($contexto, '41000442', horario: '2026-06-05 09:00:00');
    crearPartidoJugadoEstadisticasMigration($contexto, '41000442', horario: '2026-06-04 09:00:00');

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'jornadas' => 2,
    ]));

    $response->assertOk()
        ->assertViewHas('asistenciaReciente', ['jornadas' => 2, 'jugadores' => 2])
        ->assertViewHas('fechasAsistencia', ['2026-06-06', '2026-06-05'])
        ->assertSee('6 de junio')
        ->assertSee('5 de junio')
        ->assertDontSee('4 de junio');
});

it('consulta separada arma el roster desduplicado con jornadas por persona e incluye jugadores historicos', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    $otraCategoria = $contexto;
    $otraCategoria['categoria'] = Categoria::create([
        'idEdicion' => $contexto['edicion']->id,
        'nombreCategoria' => 'Otra categoría',
    ]);

    // Activo con dos jornadas distintas.
    Jugador::create(['dni' => '41000451', 'nombre' => 'Mateo', 'apellido' => 'Duarte']);
    crearPartidoJugadoEstadisticasMigration($contexto, '41000451', horario: '2026-06-05 09:00:00');
    crearPartidoJugadoEstadisticasMigration($otraCategoria, '41000451', horario: '2026-06-06 10:00:00');

    // Dos asistencias el mismo día en categorías distintas: una sola fila,
    // y el conteo por persona es de días calendario distintos.
    Jugador::create(['dni' => '41000452', 'nombre' => 'Thiago', 'apellido' => 'Benítez']);
    crearPartidoJugadoEstadisticasMigration($contexto, '41000452', horario: '2026-06-06 09:00:00');
    crearPartidoJugadoEstadisticasMigration($otraCategoria, '41000452', horario: '2026-06-06 11:00:00');

    // Histórico: tiene líneas de planilla pero no está en la lista de buena
    // fe activa, así que no sale en el listado de deportes y sí en la asistencia.
    Jugador::create(['dni' => '41000453', 'nombre' => 'Lucas', 'apellido' => 'Cabrera']);
    crearPartidoJugadoEstadisticasMigration($contexto, '41000453', horario: '2026-06-06 12:00:00');

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'jornadas' => 2,
    ]));

    $contenido = $response->assertOk()->getContent();

    expect($contenido)
        ->toMatch('/Duarte, Mateo[\s\S]{0,400}?2 jornadas/')
        ->toMatch('/Benítez, Thiago[\s\S]{0,400}?1 jornada/');

    expect(substr_count($contenido, 'Cabrera, Lucas'))->toBe(1);
});

it('consulta separada filtra el roster sin cambiar el total de asistencia ni el listado de deportes', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();
    $otraCategoria = $contexto;
    $otraCategoria['categoria'] = Categoria::create([
        'idEdicion' => $contexto['edicion']->id,
        'nombreCategoria' => 'Otra categoría',
    ]);

    foreach ([
        '41000471' => 'Duarte',
        '41000472' => 'Sosa',
        '41000473' => 'Álvarez',
    ] as $dni => $apellido) {
        crearJugadorActivoEstadisticasMigration($contexto, $dni, 'Prueba', $apellido);
        crearPartidoJugadoEstadisticasMigration($otraCategoria, $dni, horario: '2026-06-05 09:00:00');
        crearPartidoJugadoEstadisticasMigration($contexto, $dni, horario: '2026-06-06 09:00:00');
    }

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'busquedaAsistencia' => 'sosa',
    ]));

    // El total de asistencia es de toda la cohorte: la búsqueda solo filtra
    // el roster, no el número grande.
    $response->assertOk()
        ->assertViewHas('asistenciaReciente', ['jornadas' => 2, 'jugadores' => 3]);

    expect($response->viewData('rosterAsistencia'))->toBeInstanceOf(LengthAwarePaginator::class)
        ->and($response->viewData('rosterAsistencia')->total())->toBe(1)
        ->and($response->viewData('rosterAsistencia')->first()->apellido)->toBe('Sosa')
        // El listado de deportes no se filtra con la búsqueda de asistencia.
        ->and($response->viewData('jugadoresData')->total())->toBe(3);
});

it('consulta separada pagina el roster con su propio parámetro sin tocar la página del listado', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();

    foreach (range(1, 25) as $i) {
        $dni = (string) (41200000 + $i);
        crearJugadorActivoEstadisticasMigration($contexto, $dni, 'Jugador'.$i, 'Asistente');
        crearPartidoJugadoEstadisticasMigration($contexto, $dni, horario: '2026-06-06 09:00:00');
    }

    // El parámetro de página propio pagina el roster y deja el listado en la 1.
    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'paginaAsistencia' => 2,
    ]));

    $response->assertOk();

    expect($response->viewData('rosterAsistencia')->currentPage())->toBe(2)
        ->and($response->viewData('rosterAsistencia')->count())->toBe(5)
        ->and($response->viewData('jugadoresData')->currentPage())->toBe(1)
        // Con page=2 es el listado el que se pagina y el roster queda en la 1.
        ->and($this->actingAs($admin)->get(route('estadisticas-jugadores', [
            'idEdicion' => $contexto['edicion']->id,
            'page' => 2,
        ]))->viewData('rosterAsistencia')->currentPage())->toBe(1);

    // El link de la página 2 del roster conserva la edición y la búsqueda.
    $respuestaConBusqueda = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'busquedaAsistencia' => 'Asistente',
    ]));

    $contenido = $respuestaConBusqueda->assertOk()->getContent();

    preg_match('/<a[^>]*href="([^"]*paginaAsistencia=2[^"]*)"/', $contenido, $coincidencias);

    expect($coincidencias[1] ?? null)->not->toBeNull()
        ->and(html_entity_decode($coincidencias[1] ?? ''))
        ->toContain('idEdicion='.$contexto['edicion']->id)
        ->toContain('busquedaAsistencia=Asistente');
});

it('consulta separada no muestra la tabla deportiva al abrir asistencia', function () {
    $this->actingAs(crearAdminEstadisticasJugadoresMigration())
        ->get(route('estadisticas-jugadores'))
        ->assertOk()
        ->assertSeeText('Quiénes asistieron')
        ->assertDontSee('id="jugadores"', false)
        ->assertDontSeeText('Participaciones mínimas');
});

it('consulta separada conserva la edición elegida y escapa los textos del roster', function () {
    $this->travelTo(now()->setDate(2026, 6, 10));
    $admin = crearAdminEstadisticasJugadoresMigration();
    $contexto = crearContextoEstadisticasJugadoresMigration();

    crearJugadorActivoEstadisticasMigration($contexto, '41000461', '"Zolea"', 'Rojo');
    crearPartidoJugadoEstadisticasMigration($contexto, '41000461', horario: '2026-06-06 09:00:00');

    $response = $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'busquedaAsistencia' => '"><script>alert(1)</script>',
    ]));

    $response->assertOk();

    $this->actingAs($admin)->get(route('estadisticas-jugadores', ['idEdicion' => $contexto['edicion']->id]))
        ->assertOk()->assertSee('&quot;Zolea&quot;', false);

    $contenido = $response->getContent();

    expect($contenido)
        ->toContain('name="idEdicion" value="'.$contexto['edicion']->id.'"')
        ->toContain('vista=jugadores')
        ->toContain('id="asistencia"')
        ->not->toContain('id="jugadores"')
        ->toContain('&quot;&gt;&lt;script&gt;')
        ->not->toContain('<script>alert');
});

it('consulta separada muestra los estados vacios de la asistencia', function () {
    $admin = crearAdminEstadisticasJugadoresMigration();

    // Sin edición elegida.
    $this->actingAs($admin)->get(route('estadisticas-jugadores'))
        ->assertOk()
        ->assertSee('Elegí una edición.');

    // Con edición pero sin jornadas jugadas.
    $contexto = crearContextoEstadisticasJugadoresMigration();
    $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
    ]))->assertOk()
        ->assertViewHas('asistenciaReciente', ['jornadas' => 0, 'jugadores' => 0])
        ->assertSee('Todavía no hay jornadas jugadas en esta edición.')
        ->assertSee('No hay asistencias registradas en esta edición.');

    // Con jornadas jugadas pero sin coincidencias en la búsqueda del roster.
    Jugador::create(['dni' => '41000481', 'nombre' => 'Mateo', 'apellido' => 'Duarte']);
    crearPartidoJugadoEstadisticasMigration($contexto, '41000481', horario: '2026-06-06 09:00:00');

    $this->actingAs($admin)->get(route('estadisticas-jugadores', [
        'idEdicion' => $contexto['edicion']->id,
        'busquedaAsistencia' => 'Inexistente',
    ]))->assertOk()
        ->assertSee('No hay coincidencias en la asistencia.');
});

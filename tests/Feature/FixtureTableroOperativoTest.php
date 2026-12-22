<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\Fecha;
use App\Models\Grupo;
use App\Models\Partido;

it('presenta los partidos con fechas, escudos y datos reales del partido', function () {
    $edicion = Edicion::create(['nombre' => 'Edicion Tablero']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 14']);
    $grupo = Grupo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Grupo A']);
    $fecha = Fecha::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Fecha 1']);
    $local = Equipo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Leones', 'foto' => 'leones.png']);
    $visitante = Equipo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Tigres', 'foto' => 'tigres.png']);
    $partido = Partido::create([
        'idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'idGrupo' => $grupo->id,
        'idFechas' => $fecha->id, 'idEquipoLocal' => $local->id, 'idEquipoVisitante' => $visitante->id,
        'jugado' => 1, 'golesEquipoLocal' => 2, 'golesEquipoVisitante' => 1,
        'horario_datetime' => '2025-01-01 12:00:00', 'cancha' => 1,
    ]);

    $respuesta = $this->get(route('fixture', ['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'idFecha' => $fecha->id]));
    $respuesta->assertOk()->assertSee('Partidos')
        ->assertSee('Leones')->assertSee('Tigres')
        ->assertSee('2 - 1')
        ->assertSee('fotos/equipos/chicos/leones.png.webp', false)
        ->assertSee('fotos/equipos/chicos/tigres.png.webp', false)
        ->assertSee('id="partido-'.$partido->id.'"', false)
        ->assertSee('Ver planilla')
        ->assertSee('id="fecha-'.$fecha->id.'"', false);

    $todas = $this->get(route('fixture', ['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'estado' => 'todos', 'idFecha' => 'todas']));
    $todas->assertOk()
        ->assertSee('id="fecha-'.$fecha->id.'"', false)
        ->assertSee('idFecha=todas', false);
});

/**
 * Edición con un partido finalizado (2-1) y otro pendiente sin horario, ambos en la misma fecha.
 *
 * @return array{edicion: Edicion, categoria: Categoria, fecha: Fecha, finalizado: Partido, pendiente: Partido}
 */
function tableroEscenario(): array
{
    $edicion = Edicion::create(['nombre' => 'Apertura Tablero']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 12']);
    $grupo = Grupo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Grupo B']);
    $fecha = Fecha::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => 'Fecha 7']);
    $equipos = collect(['Leones', 'Tigres', 'Pumas', 'Halcones'])->mapWithKeys(fn ($nombre) => [
        $nombre => Equipo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => $nombre, 'foto' => strtolower($nombre).'.png']),
    ]);

    $crear = fn (string $local, string $visitante, array $extra) => Partido::create([
        'idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'idGrupo' => $grupo->id,
        'idFechas' => $fecha->id, 'idEquipoLocal' => $equipos[$local]->id, 'idEquipoVisitante' => $equipos[$visitante]->id,
    ] + $extra);

    return [
        'edicion' => $edicion,
        'categoria' => $categoria,
        'fecha' => $fecha,
        'finalizado' => $crear('Leones', 'Tigres', ['jugado' => 1, 'golesEquipoLocal' => 2, 'golesEquipoVisitante' => 1, 'horario_datetime' => '2025-01-01 12:00:00', 'cancha' => 1]),
        'pendiente' => $crear('Pumas', 'Halcones', ['jugado' => 0, 'cancha' => 2]),
    ];
}

it('renderiza el partido pendiente con equipos, escudos y datos de cancha', function () {
    $escenario = tableroEscenario();

    $respuesta = $this->get(route('fixture', ['idEdicion' => $escenario['edicion']->id, 'idCategoria' => $escenario['categoria']->id, 'idFecha' => $escenario['fecha']->id]));

    $respuesta->assertOk()
        ->assertSee('id="partido-'.$escenario['finalizado']->id.'"', false)
        ->assertSee('id="partido-'.$escenario['pendiente']->id.'"', false)
        ->assertSee('2 - 1')
        ->assertSee('vs')
        ->assertSee('Pumas')->assertSee('Halcones')
        ->assertSee('C2')
        ->assertSee('fotos/equipos/chicos/pumas.png.webp', false)
        ->assertSee('fotos/equipos/chicos/halcones.png.webp', false)
        ->assertSee('Ver planilla');
});

it('presenta la fecha con su nombre y el día real de los partidos', function () {
    $escenario = tableroEscenario();

    $this->get(route('fixture', ['idEdicion' => $escenario['edicion']->id, 'idCategoria' => $escenario['categoria']->id, 'idFecha' => $escenario['fecha']->id]))
        ->assertOk()
        ->assertSee('Fecha 7')
        ->assertSee('Miércoles 1 de enero')
        ->assertDontSee('>Jornada<', false);
});

it('conserva la búsqueda GET del servidor y el filtro de estado en los campos ocultos', function () {
    $escenario = tableroEscenario();

    $this->get(route('fixture', ['idEdicion' => $escenario['edicion']->id, 'idCategoria' => $escenario['categoria']->id, 'estado' => 'finalizados', 'equipo' => 'Leones']))
        ->assertOk()
        ->assertSee('action="'.route('fixture').'"', false)
        ->assertSee('aria-label="Buscar equipo por nombre"', false)
        ->assertSee('name="estado" value="finalizados"', false)
        ->assertSee('type="search" name="equipo" value="Leones"', false)
        ->assertSee('Leones');
});

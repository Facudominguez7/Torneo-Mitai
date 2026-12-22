<?php

// Finales: reutiliza la fila de partido compartida x-ce.partido para mostrar
// equipos, marcador, penales, resultado global y el enlace de planilla pública
// con tipoPartido=instancia_final.

use App\Models\Categoria;
use App\Models\Copa;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\Fase;
use App\Models\InstanciaFinal;
use Illuminate\Support\Facades\DB;

it('renderiza una instancia final finalizada con marcador, penales y resultado global', function () {
    $edicion = Edicion::create(['nombre' => 'Edicion Instancias Compartidas']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 16']);
    $fase = Fase::create(['nombre' => 'Final']);
    $local = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Mitai Rojo',
        'foto' => 'rojo.png',
    ]);
    $visitante = Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Mitai Negro',
        'foto' => 'negro.png',
    ]);

    $instancia = InstanciaFinal::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'idFase' => $fase->id,
        'idEquipoLocal' => $local->id,
        'idEquipoVisitante' => $visitante->id,
        'golesEquipoLocal' => 2,
        'golesEquipoVisitante' => 2,
        'penalesEquipoLocal' => 5,
        'penalesEquipoVisitante' => 4,
        'horario' => now()->subDay(),
        'cancha' => '1',
    ]);
    $instancia->resultadoGlobal = '4 - 3';
    $instancia->save();

    $respuesta = $this->get(route('instancias-finales', ['idEdicion' => $edicion->id]));

    $respuesta->assertOk()
        ->assertSee('Mitai Rojo')
        ->assertSee('Mitai Negro')
        ->assertSee('2 - 2')
        ->assertSee('Pen. 5 - 4')
        ->assertSee('Global 4 - 3')
        ->assertSee('id="partido-'.$instancia->id.'"', false);

    // El enlace de planilla pública apunta a instancia_final, no a partido
    // (el atributo x-on:click JSON-encodea la URL, por eso se verifican sus partes).
    $respuesta->assertSee('planillas-publicas\/instancia_final', false)
        ->assertSee($instancia->public_token, false);
});

it('muestra un estado vacío real y filtros utilizables sin javascript', function () {
    $edicion = Edicion::create(['nombre' => 'Edición sin finales']);

    $this->get(route('instancias-finales', ['idEdicion' => $edicion->id]))
        ->assertOk()
        ->assertSee('No hay partidos de finales para esta selección.')
        ->assertDontSee('Limpiar filtros')
        ->assertSee('Aplicar')
        ->assertSee('Edición sin finales')
        ->assertSee('type="hidden" name="idEdicion"', false)
        ->assertDontSee('<select name="idEdicion"', false);
});

it('ofrece limpiar únicamente cuando el resultado vacío tiene filtros activos', function () {
    $edicion = Edicion::create(['nombre' => 'Edición filtrada']);
    $copa = Copa::create(['idEdicion' => $edicion->id, 'nombre' => 'Copa de Oro']);

    $response = $this->get(route('instancias-finales', ['idEdicion' => $edicion->id, 'copa' => $copa->id]))
        ->assertOk()
        ->assertSee('No hay partidos de finales para esta selección.')
        ->assertSee('Limpiar filtros');

    expect(html_entity_decode($response->getContent(), ENT_QUOTES))
        ->toContain(route('instancias-finales', ['idEdicion' => $edicion->id]));
});

it('indica un perdedor individual únicamente cuando el resultado lo determina', function (?int $local, ?int $visitante, ?int $penalLocal, ?int $penalVisitante, ?string $ganador) {
    $edicion = Edicion::create(['nombre' => 'Edición ganadores']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 16']);
    $fase = Fase::create(['nombre' => 'Final']);
    $equipoLocal = Equipo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Mitai Rojo', 'foto' => 'rojo.png']);
    $equipoVisitante = Equipo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Mitai Negro', 'foto' => 'negro.png']);
    InstanciaFinal::create([
        'idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'idFase' => $fase->id,
        'idEquipoLocal' => $equipoLocal->id, 'idEquipoVisitante' => $equipoVisitante->id,
        'golesEquipoLocal' => $local, 'golesEquipoVisitante' => $visitante,
        'penalesEquipoLocal' => $penalLocal, 'penalesEquipoVisitante' => $penalVisitante,
        'horario' => now()->subDay(), 'cancha' => '1',
    ]);
    $html = $this->get(route('instancias-finales', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    $perdedores = $xpath->query('//li[contains(concat(" ", normalize-space(@class), " "), " partido-card ")]//span[contains(concat(" ", normalize-space(@class), " "), " ce-pierde ")]');

    if ($ganador === null) {
        expect($perdedores->length)->toBe(0);
    } else {
        $perdedor = $ganador === 'Mitai Rojo' ? 'Mitai Negro' : 'Mitai Rojo';
        expect($perdedores->length)->toBe(1)
            ->and($perdedores->item(0)->textContent)->toContain($perdedor);
    }
})->with([
    'goles local' => [2, 1, null, null, 'Mitai Rojo'],
    'goles visita' => [0, 1, null, null, 'Mitai Negro'],
    'penales visita' => [2, 2, 3, 4, 'Mitai Negro'],
    'empate' => [2, 2, null, null, null],
    'penales incompletos' => [2, 2, 3, null, null],
    'penales empatados' => [2, 2, 3, 3, null],
    'marcador ausente' => [null, null, null, null, null],
    'gol visitante ausente' => [1, null, 5, 4, null],
    'gol local ausente' => [null, 1, 5, 4, null],
]);

it('agrupa las finales en copas y el camino en etapas desplegables por categoría', function () {
    $edicion = Edicion::create(['nombre' => 'Edición etapas']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 16']);
    $local = Equipo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Local', 'foto' => 'local.png']);
    $visitante = Equipo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Visitante', 'foto' => 'visita.png']);
    foreach (['Final' => 30, 'Gran Final' => 31, 'Semifinal' => 20, 'Tumbada - Ida' => 10] as $nombre => $secuencia) {
        $fase = Fase::create(['nombre' => $nombre]);
        DB::table('fases')->where('id', $fase->id)->update(['secuencia' => $secuencia]);
        InstanciaFinal::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'idFase' => $fase->id, 'idEquipoLocal' => $local->id, 'idEquipoVisitante' => $visitante->id, 'horario' => now(), 'cancha' => '1']);
    }

    $html = $this->get(route('instancias-finales', ['idEdicion' => $edicion->id]))
        ->assertOk()
        ->assertSee('Sub 16')
        ->assertSeeInOrder(['Tumbada - Ida', 'Semifinal'])
        ->getContent();

    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($dom);
    $copas = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " ce-copa ")]');
    $etapas = $xpath->query('//details[contains(concat(" ", normalize-space(@class), " "), " ce-fase ")]');

    expect($copas->length)->toBe(1)
        ->and($copas->item(0)->textContent)->toContain('Final')
        ->and($xpath->query('.//li[contains(concat(" ", normalize-space(@class), " "), " partido-card ")]', $copas->item(0))->length)->toBe(2)
        ->and($etapas->length)->toBe(2)
        ->and($etapas->item(0)->textContent)->toContain('Tumbada - Ida')
        ->and($etapas->item(1)->textContent)->toContain('Semifinal');
});

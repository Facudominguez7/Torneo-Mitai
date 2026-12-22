<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;

function crearDatosTablaVallas(): array
{
    $edicion = Edicion::create(['nombre' => 'Edición Vallas']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 15']);
    foreach (['Equipo Uno' => 2, 'Equipo Dos' => 4, 'Equipo Tres' => 7] as $nombre => $goles) {
        $equipo = Equipo::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'nombre' => $nombre, 'foto' => 'escudo.png']);
        EquipoEdicion::create(['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id, 'idEquipo' => $equipo->id, 'golesContra' => $goles]);
    }

    return [$edicion, $categoria];
}

it('muestra la tabla defensiva con orden, escudos reales y goles recibidos', function () {
    [$edicion, $categoria] = crearDatosTablaVallas();
    $respuesta = $this->get(route('tabla-vallas', ['idEdicion' => $edicion->id, 'idCategoria' => $categoria->id]))
        ->assertOk()->assertSee('Vallas menos vencidas')->assertSee('Goles recibidos en grupos y finales');
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="UTF-8">'.$respuesta->getContent());
    $xpath = new DOMXPath($dom);
    $filas = $xpath->query('//ol[@id="ce-vallas"]//div[contains(concat(" ", normalize-space(@class), " "), " ce-goleador ")]');

    expect($filas->length)->toBe(3)
        ->and($filas->item(0)->getAttribute('data-ce-equipo'))->toBe('Equipo Uno')
        ->and(preg_replace('/\s+/u', ' ', $filas->item(0)->textContent))->toMatch('/\b2\s+goles recibidos\b/iu')
        ->and(preg_replace('/\s+/u', ' ', $filas->item(0)->textContent))->toContain('Sub 15')
        ->and($xpath->query('.//img[contains(@src, "escudo.png")]', $filas->item(0))->length)->toBe(1);
});

it('muestra todas las categorías al enviar el selector vacío', function () {
    [$edicion] = crearDatosTablaVallas();
    $this->get(route('tabla-vallas', ['idEdicion' => $edicion->id, 'idCategoria' => '']))
        ->assertOk()->assertSee('Equipo Uno')->assertSee('Equipo Tres');
});

it('conserva el orden alternativo y evita presentar ese orden como podio', function () {
    [$edicion] = crearDatosTablaVallas();
    $response = $this->get(route('tabla-vallas', ['idEdicion' => $edicion->id, 'sort' => 'equipo', 'dir' => 'desc']));
    $response->assertOk()->assertDontSee('1° puesto')->assertSeeInOrder(['Equipo Uno', 'Equipo Tres', 'Equipo Dos']);
});

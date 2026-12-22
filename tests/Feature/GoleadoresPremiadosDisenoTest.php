<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\Goleador;

function crearGoleadorPremiadoDiseno(Edicion $edicion, string $jugador, string $categoria, string $equipo, string $foto): void
{
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => $categoria]);
    $equipo = Equipo::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'nombre' => $equipo,
        'foto' => $foto,
    ]);

    Goleador::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'idEquipo' => $equipo->id,
        'nombre' => $jugador,
    ]);
}

function xpathGoleadoresPremiadosDiseno(string $html): DOMXPath
{
    $documento = new DOMDocument;
    @$documento->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($documento);
}

it('muestra los premiados con sus datos y escudos en orden descendente de categoría', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Premiados']);
    crearGoleadorPremiadoDiseno($edicion, 'Lucía Cancha', 'Sub 10', 'Club Sauce', 'sauce-premiado.png');
    crearGoleadorPremiadoDiseno($edicion, 'Mateo Cancha', 'Sub 16', 'Club Tala', 'tala-premiado.png');

    $respuesta = $this->get(route('goleadores', ['idEdicion' => $edicion->id]))->assertOk()
        ->assertSee('Goleadores premiados');
    $xpath = xpathGoleadoresPremiadosDiseno($respuesta->getContent());
    $filas = $xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]');

    expect($filas->length)->toBe(2)
        ->and($filas->item(0)->textContent)->toContain('Mateo Cancha')->toContain('Sub 16')->toContain('Club Tala')
        ->and($filas->item(1)->textContent)->toContain('Lucía Cancha')->toContain('Sub 10')->toContain('Club Sauce');

    foreach ([['Mateo Cancha', 'Club Tala', 'tala-premiado.png'], ['Lucía Cancha', 'Club Sauce', 'sauce-premiado.png']] as [$jugador, $equipo, $foto]) {
        $fila = $xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ") and @data-ce-equipo="'.$equipo.'"]')->item(0);
        expect($fila)->not->toBeNull()
            ->and($xpath->query('.//strong[normalize-space()="'.$jugador.'"]', $fila)->length)->toBe(1)
            ->and($xpath->query('.//img[@src="'.asset('fotos/equipos/chicos/'.$foto.'.webp').'"]', $fila)->length)->toBe(1);
    }

    expect($respuesta->getContent())->not->toContain('blur-3xl');
});

it('filtra premiados por edición sin consultar la tabla de goleadores', function () {
    $primera = Edicion::create(['nombre' => 'Edición Premios Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Premios Segunda']);
    crearGoleadorPremiadoDiseno($primera, 'Alma Primera', 'Sub 11', 'Club Cedro', 'cedro.png');
    crearGoleadorPremiadoDiseno($segunda, 'Bruno Segundo', 'Sub 15', 'Club Ceibo', 'ceibo.png');

    foreach ([[$primera, 'Alma Primera', 'Bruno Segundo'], [$segunda, 'Bruno Segundo', 'Alma Primera']] as [$edicion, $visible, $oculto]) {
        $this->get(route('goleadores', ['idEdicion' => $edicion->id]))
            ->assertOk()->assertSee($visible)->assertDontSee($oculto);
    }
});

it('conserva el estado vacío sin edición y en una edición sin premiados', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Premios Vacía']);

    foreach ([route('goleadores'), route('goleadores', ['idEdicion' => $edicion->id])] as $url) {
        $respuesta = $this->get($url)->assertOk()->assertSee('Sin registros para la edición seleccionada.');
        $xpath = xpathGoleadoresPremiadosDiseno($respuesta->getContent());
        expect($xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]')->length)->toBe(0);
    }
});

it('ofrece menú de ediciones accesible con la edición activa marcada para premiados', function () {
    $primera = Edicion::create(['nombre' => 'Edición Menú Premios Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Menú Premios Segunda']);

    foreach ([$primera, $segunda] as $seleccionada) {
        $respuesta = $this->get(route('goleadores', ['idEdicion' => $seleccionada->id]))->assertOk();
        $xpath = xpathGoleadoresPremiadosDiseno($respuesta->getContent());
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';
        $enlace = $menu.'//a[@href="'.route('goleadores', ['idEdicion' => $seleccionada->id]).'"]';

        expect($xpath->query($menu.'/summary[contains(., "'.$seleccionada->nombre.'")]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('goleadores', ['idEdicion' => $primera->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('goleadores', ['idEdicion' => $segunda->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($enlace.'[@aria-current="true"]')->length)->toBe(1)
            ->and($xpath->query('//main//form//select[@name="idEdicion"]')->length)->toBe(0);
    }
});

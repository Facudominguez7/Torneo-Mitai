<?php

use App\Models\Campeon;
use App\Models\Categoria;
use App\Models\Copa;
use App\Models\Edicion;
use App\Models\Equipo;

function crearCampeonDiseno(Edicion $edicion, string $copa, string $nombre, string $categoria, string $foto): void
{
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => $categoria]);
    $equipo = Equipo::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'nombre' => $nombre,
        'foto' => $foto,
    ]);
    $copa = Copa::firstOrCreate(['nombre' => $copa]);

    Campeon::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'idEquipo' => $equipo->id,
        'idCopa' => $copa->id,
    ]);
}

function xpathCampeones(string $html): DOMXPath
{
    $documento = new DOMDocument;
    @$documento->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($documento);
}

it('agrupa los campeones de las cuatro copas con categoría y escudo de la edición elegida', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Prueba Uno']);
    $copas = [
        ['Copa de Oro', 'Club Alerce', 'Sub 11', 'alerce.png'],
        ['Copa de Plata', 'Club Ceibo', 'Sub 12', 'ceibo.png'],
        ['Copa de Bronce', 'Club Lapacho', 'Sub 13', 'lapacho.png'],
        ["Copa Mita'í", 'Club Jacarandá', 'Sub 14', 'jacaranda.png'],
    ];

    foreach ($copas as [$copa, $equipo, $categoria, $foto]) {
        crearCampeonDiseno($edicion, $copa, $equipo, $categoria, $foto);
    }

    $respuesta = $this->get(route('campeones', ['idEdicion' => $edicion->id]))->assertOk();
    $xpath = xpathCampeones($respuesta->getContent());

    foreach ($copas as [$copa, $equipo, $categoria, $foto]) {
        $seccion = $xpath->query('//main//section[.//h2[contains(., "'.$copa.'")]]')->item(0);
        expect($seccion)->not->toBeNull();
        $filas = $xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ") and @data-ce-equipo="'.$equipo.'"]', $seccion);
        expect($filas->length)->toBe(1);
        $fila = $filas->item(0);
        expect($fila->textContent)->toContain($categoria)
            ->and($xpath->query('.//img[contains(@src, "'.$foto.'")]', $fila)->length)->toBe(1);
    }
});

it('conserva el menú de ediciones y cambia los resultados al elegir otra edición', function () {
    $primera = Edicion::create(['nombre' => 'Edición Prueba Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Prueba Segunda']);
    crearCampeonDiseno($primera, 'Copa de Oro', 'Club Sauce', 'Sub 10', 'sauce.png');
    crearCampeonDiseno($segunda, 'Copa de Oro', 'Club Tala', 'Sub 16', 'tala.png');

    foreach ([[$primera, 'Club Sauce', 'Club Tala'], [$segunda, 'Club Tala', 'Club Sauce']] as [$edicion, $visible, $oculto]) {
        $respuesta = $this->get(route('campeones', ['idEdicion' => $edicion->id]))
            ->assertOk()->assertSee($visible)->assertDontSee($oculto);
        $xpath = xpathCampeones($respuesta->getContent());
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';
        $enlace = $menu.'//a[@href="'.route('campeones', ['idEdicion' => $edicion->id]).'"]';

        expect($xpath->query($menu.'/summary[contains(., "'.$edicion->nombre.'")]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('campeones', ['idEdicion' => $primera->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('campeones', ['idEdicion' => $segunda->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($enlace.'[@aria-current="true"]')->length)->toBe(1);
    }
});

it('muestra el estado vacío sin edición y para cada copa sin campeones', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Prueba Vacía']);
    $mensaje = 'Sin equipos registrados en esta copa.';

    foreach ([route('campeones'), route('campeones', ['idEdicion' => $edicion->id])] as $url) {
        $respuesta = $this->get($url)->assertOk()->assertSee($mensaje);
        $xpath = xpathCampeones($respuesta->getContent());
        expect($xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]')->length)->toBe(0)
            ->and(substr_count($respuesta->getContent(), $mensaje))->toBe(4);
    }
});

it('presenta la jerarquía editorial con secciones semánticas en orden y oro destacado', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Prueba Jerarquía']);
    foreach (['Copa de Oro', 'Copa de Plata', 'Copa de Bronce', "Copa Mita'í"] as $indice => $copa) {
        crearCampeonDiseno($edicion, $copa, 'Club Diseño '.($indice + 1), 'Categoría '.($indice + 1), 'diseno-'.$indice.'.png');
    }

    $respuesta = $this->get(route('campeones', ['idEdicion' => $edicion->id]))->assertOk();
    $xpath = xpathCampeones($respuesta->getContent());
    $secciones = $xpath->query('//main//section[.//h2]');

    expect($xpath->query('//main//h1')->length)->toBe(1)
        ->and($secciones->length)->toBe(4);
    foreach ([['Oro', 'copa-de-oro'], ['Plata', 'copa-de-plata'], ['Bronce', 'copa-de-bronce'], ['Mita', 'copa-mitai']] as $indice => [$copa, $slug]) {
        $seccion = $secciones->item($indice);
        expect($xpath->query('.//h2[contains(., "'.$copa.'") and @data-copa="'.$slug.'"]', $seccion)->length)->toBe(1)
            ->and($xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]', $seccion)->length)->toBe(1);
    }
    expect($respuesta->getContent())->not->toContain('blur-3xl');
});

it('ofrece un menú de ediciones estilizado con la edición activa marcada', function () {
    $primera = Edicion::create(['nombre' => 'Edición Menú Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Menú Segunda']);

    foreach ([$primera, $segunda] as $seleccionada) {
        $respuesta = $this->get(route('campeones', ['idEdicion' => $seleccionada->id]))->assertOk();
        $xpath = xpathCampeones($respuesta->getContent());
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';
        $enlace = $menu.'//a[@href="'.route('campeones', ['idEdicion' => $seleccionada->id]).'"]';

        expect($xpath->query($menu.'/summary[contains(., "'.$seleccionada->nombre.'")]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('campeones', ['idEdicion' => $primera->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('campeones', ['idEdicion' => $segunda->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($enlace.'[@aria-current="true"]')->length)->toBe(1)
            ->and($xpath->query('//main//form//select[@name="idEdicion"]')->length)->toBe(0);
    }
});

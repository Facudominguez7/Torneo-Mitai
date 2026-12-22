<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\VallaMenosVencida;

function crearVallaPremiadaDiseno(Edicion $edicion, string $arquero, string $categoria, string $equipo, string $foto, ?int $goles): void
{
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => $categoria]);
    $equipo = Equipo::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'nombre' => $equipo,
        'foto' => $foto,
    ]);

    VallaMenosVencida::create([
        'idEdicion' => $edicion->id,
        'idCategoria' => $categoria->id,
        'idEquipo' => $equipo->id,
        'nombre' => $arquero,
    ]);

    if ($goles !== null) {
        EquipoEdicion::create([
            'idEdicion' => $edicion->id,
            'idCategoria' => $categoria->id,
            'idEquipo' => $equipo->id,
            'golesContra' => $goles,
        ]);
    }
}

function xpathVallasPremiadasDiseno(string $html): DOMXPath
{
    $documento = new DOMDocument;
    @$documento->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($documento);
}

it('muestra arqueros premiados con escudos y goles de sus equipos en orden descendente de categoría', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Arqueros']);
    crearVallaPremiadaDiseno($edicion, 'Luz Arco', 'Sub 10', 'Club Sauce', 'sauce-valla.png', 7);
    crearVallaPremiadaDiseno($edicion, 'Mateo Arco', 'Sub 16', 'Club Tala', 'tala-valla.png', 0);
    crearVallaPremiadaDiseno($edicion, 'Alma Arco', 'Sub 12', 'Club Cedro', 'cedro-valla.png', null);

    $respuesta = $this->get(route('vallas', ['idEdicion' => $edicion->id]))->assertOk();
    $xpath = xpathVallasPremiadasDiseno($respuesta->getContent());
    $filas = $xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]');

    expect($filas->length)->toBe(3)
        ->and($filas->item(0)->textContent)->toContain('Mateo Arco')->toContain('Sub 16')->toContain('Club Tala')
        ->and($filas->item(1)->textContent)->toContain('Alma Arco')->toContain('Sub 12')->toContain('Club Cedro')
        ->and($filas->item(2)->textContent)->toContain('Luz Arco')->toContain('Sub 10')->toContain('Club Sauce');

    foreach ([['Mateo Arco', 'Club Tala', 'tala-valla.png', 0], ['Alma Arco', 'Club Cedro', 'cedro-valla.png', 0], ['Luz Arco', 'Club Sauce', 'sauce-valla.png', 7]] as [$arquero, $equipo, $foto, $goles]) {
        $fila = $xpath->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ") and @data-ce-equipo="'.$equipo.'"]')->item(0);
        expect($fila)->not->toBeNull()
            ->and($xpath->query('.//strong[normalize-space()="'.$arquero.'"]', $fila)->length)->toBe(1)
            ->and($xpath->query('.//img[@src="'.asset('fotos/equipos/chicos/'.$foto.'.webp').'"]', $fila)->length)->toBe(1)
            ->and(preg_replace('/\s+/u', ' ', $fila->textContent))->toMatch('/\b'.$goles.'\s+goles recibidos\b/iu');
    }

    expect($respuesta->getContent())->not->toContain('blur-3xl');
});

it('filtra los arqueros premiados por edición y mantiene distinta la tabla de vallas', function () {
    $primera = Edicion::create(['nombre' => 'Edición Vallas Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Vallas Segunda']);
    crearVallaPremiadaDiseno($primera, 'Nora Primera', 'Sub 11', 'Club Ceibo', 'ceibo-valla.png', 3);
    crearVallaPremiadaDiseno($segunda, 'Bruno Segundo', 'Sub 15', 'Club Ombú', 'ombu-valla.png', 9);

    foreach ([[$primera, 'Nora Primera', 'Bruno Segundo'], [$segunda, 'Bruno Segundo', 'Nora Primera']] as [$edicion, $visible, $oculto]) {
        $this->get(route('vallas', ['idEdicion' => $edicion->id]))
            ->assertOk()->assertSee($visible)->assertDontSee($oculto);
    }

    expect(route('vallas'))->not->toBe(route('tabla-vallas'));
});

it('conserva el estado vacío sin edición y en una edición sin arqueros premiados', function () {
    $edicion = Edicion::create(['nombre' => 'Edición Vallas Vacía']);

    foreach ([route('vallas'), route('vallas', ['idEdicion' => $edicion->id])] as $url) {
        $respuesta = $this->get($url)->assertOk()->assertSee('Sin registros para la edición seleccionada.');
        expect(xpathVallasPremiadasDiseno($respuesta->getContent())->query('//main//div[contains(concat(" ", normalize-space(@class), " "), " ce-premio ")]')->length)->toBe(0);
    }
});

it('ofrece menú de ediciones accesible con la edición activa marcada para vallas premiadas', function () {
    $primera = Edicion::create(['nombre' => 'Edición Menú Vallas Primera']);
    $segunda = Edicion::create(['nombre' => 'Edición Menú Vallas Segunda']);

    foreach ([$primera, $segunda] as $seleccionada) {
        $respuesta = $this->get(route('vallas', ['idEdicion' => $seleccionada->id]))->assertOk();
        $xpath = xpathVallasPremiadasDiseno($respuesta->getContent());
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';
        $enlace = $menu.'//a[@href="'.route('vallas', ['idEdicion' => $seleccionada->id]).'"]';

        expect($xpath->query($menu.'/summary[contains(., "'.$seleccionada->nombre.'")]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('vallas', ['idEdicion' => $primera->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($menu.'//a[@href="'.route('vallas', ['idEdicion' => $segunda->id]).'"]')->length)->toBe(1)
            ->and($xpath->query($enlace.'[@aria-current="true"]')->length)->toBe(1)
            ->and($xpath->query('//main//form//select[@name="idEdicion"]')->length)->toBe(0);
    }
});

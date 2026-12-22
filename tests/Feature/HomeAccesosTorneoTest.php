<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;

function homeAccesosContexto(): Edicion
{
    $edicion = Edicion::create(['nombre' => 'Edición seleccionada']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 14']);
    Equipo::create([
        'idCategoria' => $categoria->id,
        'idEdicion' => $edicion->id,
        'nombre' => 'Equipo de prueba',
        'foto' => 'equipo.png',
    ]);
    Edicion::create(['nombre' => 'Edición más reciente']);

    return $edicion;
}

it('ofrece premios y accesos existentes para la edición seleccionada', function () {
    $edicion = homeAccesosContexto();
    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    foreach ([
        'fixture' => 'Partidos',
        'campeones' => 'Campeones',
        'subcampeones' => 'Subcampeones',
        'goleadores' => 'Goleadores premiados',
        'vallas' => 'Vallas premiadas',
        'tabla-posiciones' => 'Tabla de posiciones',
        'tabla-goleadores' => 'Goleadores',
        'instancias-finales' => 'Finales',
        'tabla-vallas' => 'Vallas menos vencidas',
    ] as $ruta => $etiqueta) {
        $url = route($ruta, ['idEdicion' => $edicion->id]);
        $enlaces = $xpath->query('//main//section[contains(concat(" ", normalize-space(@class), " "), " ce-seccion ")]//a[@href="'.$url.'"]');
        expect($enlaces->length)->toBe(1)
            ->and(trim($enlaces->item(0)->textContent))->toBe($etiqueta);
    }
});

it('separa el torneo en juego de los premios de la edición', function () {
    $edicion = homeAccesosContexto();
    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();
    $dom = new DOMDocument;
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);

    foreach ([
        'Partidos y tablas' => ['fixture', 'tabla-posiciones', 'tabla-goleadores', 'tabla-vallas', 'instancias-finales'],
        'Premios de la edición' => ['campeones', 'subcampeones', 'goleadores', 'vallas'],
    ] as $titulo => $rutas) {
        $grupo = $xpath->query('//main//section[contains(concat(" ", normalize-space(@class), " "), " ce-seccion ")][.//h2[normalize-space(.)="'.$titulo.'"]]');
        expect($grupo->length)->toBe(1);
        foreach ($rutas as $ruta) {
            $url = route($ruta, ['idEdicion' => $edicion->id]);
            expect($xpath->query('.//a[@href="'.$url.'"]', $grupo->item(0))->length)->toBe(1);
        }
        expect($xpath->query('.//a', $grupo->item(0))->length)->toBe(count($rutas));
    }
});

it('muestra el buscador de equipo aunque la edición todavía no tenga equipos', function () {
    $edicion = Edicion::create(['nombre' => 'Edición sin equipos']);
    $html = $this->get(route('home', ['idEdicion' => $edicion->id]))->assertOk()->getContent();

    expect($html)->toContain('id="ce-elegir"')
        ->and($html)->toContain('id="ce-elegir-buscar"')
        ->and($html)->toContain('Todavía no hay equipos cargados en esta edición.')
        ->and($html)->not->toContain('No encontramos equipos con ese nombre.');
});

<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

function crearAdminLayoutPanel(): User
{
    return User::factory()->create([
        'rol' => 'admin',
        'email_verified_at' => now(),
    ]);
}

function documentoLayoutPanel(string $html): DOMDocument
{
    $documento = new DOMDocument;
    expect($documento->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING))->toBeTrue();

    return $documento;
}

function clasesLayoutPanel(DOMDocument $documento, string $consulta): string
{
    $xpath = new DOMXPath($documento);
    $nodo = $xpath->query($consulta)->item(0);

    expect($nodo)->not->toBeNull();

    return $nodo->getAttribute('class');
}

function htmlAdminLayoutPanel(): string
{
    return test()->actingAs(crearAdminLayoutPanel())
        ->get(route('admin'))
        ->assertOk()
        ->getContent();
}

it('aplica las áreas seguras al sidebar, al header y al contenido principal', function () {
    $documento = documentoLayoutPanel(htmlAdminLayoutPanel());

    $sidebar = clasesLayoutPanel($documento, '//*[@id="sidebar-multi-level-sidebar"]');
    $header = clasesLayoutPanel($documento, '//header[@data-panel-edicion-header]');
    $principal = clasesLayoutPanel($documento, '//div[starts-with(@class, "relative flex min-h-screen")]');

    expect($sidebar)
        ->toContain('env(safe-area-inset-top)')
        ->toContain('env(safe-area-inset-bottom)')
        ->toContain('env(safe-area-inset-left)');

    expect($header)
        ->toContain('env(safe-area-inset-top)')
        ->toContain('env(safe-area-inset-left)')
        ->toContain('env(safe-area-inset-right)')
        ->toContain('env(safe-area-inset-left)');

    expect($principal)
        ->toContain('env(safe-area-inset-left)')
        ->toContain('env(safe-area-inset-right)')
        ->toContain('env(safe-area-inset-bottom)');
});

it('mantiene las áreas seguras del shell en escritorio sin perder el ancho del sidebar', function () {
    $documento = documentoLayoutPanel(htmlAdminLayoutPanel());

    $sidebar = clasesLayoutPanel($documento, '//*[@id="sidebar-multi-level-sidebar"]');
    $header = clasesLayoutPanel($documento, '//header[@data-panel-edicion-header]');
    $principal = clasesLayoutPanel($documento, '//div[starts-with(@class, "relative flex min-h-screen")]');

    expect($sidebar)->toContain('lg:w-64')
        ->toContain('lg:!w-[calc(16rem+env(safe-area-inset-left))]')
        ->and($header)->toContain('lg:ml-64')
        ->toContain('lg:!ml-[calc(16rem+env(safe-area-inset-left))]')
        ->and($principal)->toContain('lg:pl-64')
        ->toContain('lg:!pl-[calc(16rem+env(safe-area-inset-left))]');
});

it('no usa texto de menos de 11 píxeles en el panel', function () {
    $html = htmlAdminLayoutPanel();

    expect($html)->not->toContain('text-[10px]')
        ->not->toContain('text-[11px]')
        ->toContain('text-[0.6875rem]');

    $vistas = [
        'views/Panel/partials/sidebar.blade.php',
        'views/Panel/partials/invitaciones-suscripcion.blade.php',
        'views/Panel/suscriptores-email.blade.php',
        'views/Panel/lista-buena-fe/show.blade.php',
    ];

    foreach ($vistas as $vista) {
        $contenido = File::get(resource_path($vista));

        preg_match_all('/text-\[([\d.]+)rem\]/', $contenido, $rems);
        preg_match_all('/text-\[([\d.]+)px\]/', $contenido, $pixeles);

        expect(array_filter($rems[1], fn (string $rem): bool => (float) $rem < 0.6875))->toBe([])
            ->and($pixeles[0])->toBe([])
            ->and($contenido)->not->toContain('text-[10px]')
            ->not->toContain('text-[11px]');
    }
});

it('permite que el encabezado se envuelva con el texto agrandado', function () {
    $documento = documentoLayoutPanel(htmlAdminLayoutPanel());

    $filaPrincipal = clasesLayoutPanel($documento, '//*[@data-panel-header-primary-row]');
    $grupoIzquierdo = clasesLayoutPanel($documento, '//*[@data-panel-header-primary-row]/div');
    $titulo = clasesLayoutPanel($documento, '//*[@data-panel-header-primary-row]//span[contains(normalize-space(.), "Mitaí Admin")]');

    expect($filaPrincipal)->toContain('flex-wrap')
        ->and($grupoIzquierdo)->toContain('flex-wrap')
        ->and($titulo)->not->toContain('whitespace-nowrap');
});

it('agranda los controles táctiles a 44 píxeles solo con puntero grueso', function () {
    $documento = documentoLayoutPanel(htmlAdminLayoutPanel());
    $xpath = new DOMXPath($documento);

    $selectores = [
        '//*[@id="sidebar-multi-level-sidebar"]//nav//a',
        '//*[@id="sidebar-multi-level-sidebar"]//nav//button[@type="button"]',
        '//*[@id="sidebar-multi-level-sidebar"]//a[normalize-space(.)="Inicio"]',
        '//*[@id="sidebar-multi-level-sidebar"]//button[normalize-space(.)="Cerrar sesión"]',
        '//*[@data-buscador-jugador]//input[@name="dni"]',
        '//*[@data-buscador-jugador]//button[@type="submit"]',
        '//*[@id="panel-edicion-select"]',
        '//*[@data-panel-edicion-form]//button[@type="submit"]',
        '//*[@id="btn-tema"]',
    ];

    foreach ($selectores as $selector) {
        $nodos = $xpath->query($selector);
        expect($nodos->length)->toBeGreaterThan(0);

        foreach ($nodos as $nodo) {
            expect($nodo->getAttribute('class'))
                ->toContain('[@media(pointer:coarse)]:min-h-11');
        }
    }
});

it('reemplaza alturas fijas por mínimas en la barra lateral', function () {
    $documento = documentoLayoutPanel(htmlAdminLayoutPanel());
    $xpath = new DOMXPath($documento);

    $logo = $xpath->query('//*[@id="sidebar-multi-level-sidebar"]//div[contains(@class, "border-b")]')->item(0);
    expect($logo->getAttribute('class'))
        ->toContain('min-h-[72px]')
        ->not->toContain(' h-[72px]');

    foreach ($xpath->query('//*[@id="sidebar-multi-level-sidebar"]//nav//a') as $enlace) {
        expect($enlace->getAttribute('class'))
            ->toContain('min-h-9')
            ->not->toContain(' h-9');
    }
});

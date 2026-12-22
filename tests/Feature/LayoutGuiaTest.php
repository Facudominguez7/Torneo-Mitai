<?php

use App\Models\User;
use Illuminate\Support\Facades\File;

/*
 * Reglas de layout del sitio público (odd/tasks/layout-hig.md): texto que
 * escala, tamaño mínimo, áreas seguras y navegación en ventanas bajas.
 */

function cssDelSitio(string $ruta): string
{
    return File::get(resource_path($ruta));
}

it('declara los tamaños de texto en unidades que escalan', function (string $ruta) {
    preg_match_all('/font(?:-size)?:[^;{}]*\b[\d.]+px[^;{}]*;/', cssDelSitio($ruta), $enPixeles);

    expect($enPixeles[0])->toBe([]);
})->with(['css/app.css', 'css/temas/mitai-cup-2027.css']);

it('no usa texto de menos de 11 píxeles en el sitio público', function (string $ruta) {
    preg_match_all('/font(?:-size)?:[^;{}]*?(?<![\d.])(0?\.\d+)rem/', cssDelSitio($ruta), $tamanos);

    expect(array_filter($tamanos[1], fn (string $rem): bool => (float) $rem < 0.6875))->toBe([]);
})->with(['css/app.css', 'css/temas/mitai-cup-2027.css']);

it('no fija texto en píxeles en las vistas públicas', function () {
    $vistas = collect(File::allFiles(resource_path('views')))
        ->reject(fn ($vista): bool => str_starts_with($vista->getRelativePathname(), 'Panel/')
            || str_starts_with($vista->getRelativePathname(), 'emails/')
            || str_starts_with($vista->getRelativePathname(), 'vendor/')
            || str_contains($vista->getRelativePathname(), 'components/correo/'))
        ->filter(fn ($vista): bool => preg_match('/text-\[[\d.]+px\]/', $vista->getContents()) === 1)
        ->map(fn ($vista): string => $vista->getRelativePathname())
        ->values()
        ->all();

    expect($vistas)->toBe([]);
});

it('las guías comunes respetan las áreas seguras del dispositivo', function () {
    expect(cssDelSitio('css/app.css'))
        ->toContain('--guia-izq: max(var(--guia-margen), env(safe-area-inset-left, 0px))')
        ->toContain('--guia-der: max(var(--guia-margen), env(safe-area-inset-right, 0px))');
});

it('la navegación pública y la del perfil comparten la fila de guías', function (string $vista) {
    expect(File::get(resource_path("views/{$vista}")))
        ->toContain('nav-fila')
        ->toContain('nav-secciones');
})->with(['layouts/navigation.blade.php', 'temas/mitai-cup-2027/layouts/navigation.blade.php']);

it('la navegación pasa a una sola fila cuando la ventana es baja', function () {
    expect(cssDelSitio('css/app.css'))
        ->toMatch('/@media \(max-height: 500px\) and \(min-width: 640px\) and \(max-width: 1279px\) \{\s+#nav-principal:not\(\.nav-publica\),\s+\.nav-publica \.nav-capsula \{\s+display: flex;/');
});

it('los controles crecen a 44 píxeles en pantallas táctiles', function () {
    expect(cssDelSitio('css/app.css'))
        ->toMatch('/@media \(pointer: coarse\) \{[^@]*min-height: 2\.75rem;/');
});

it('el perfil muestra la fecha de registro sin la zona horaria', function () {
    $usuario = User::factory()->create(['created_at' => '2026-10-04 12:00:00']);

    $this->actingAs($usuario)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Desde 04 de octubre de 2026');
});

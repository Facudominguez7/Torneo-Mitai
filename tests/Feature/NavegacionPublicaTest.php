<?php

use App\Models\Edicion;
use App\Models\User;

function crearEdicionDePrueba(string $nombre): Edicion
{
    return Edicion::create([
        'nombre' => $nombre,
    ]);
}

function navPublica(string $html): string
{
    // La navegación pública se compone de la barra principal y la barra de
    // secciones: se inspeccionan juntas.
    preg_match_all('/<header\b[^>]*id="nav-principal".*?<\/header>|<nav\b.*?<\/nav>/s', $html, $coincidencias);

    return implode("\n", $coincidencias[0]);
}

function linkDeSeccion(string $html, string $textoEsperado): ?string
{
    preg_match_all('/<a\b[^>]*>(.*?)<\/a>/s', $html, $coincidencias, PREG_SET_ORDER);

    foreach ($coincidencias as $coincidencia) {
        if (str_contains(trim(strip_tags($coincidencia[1])), $textoEsperado)) {
            return $coincidencia[0];
        }
    }

    return null;
}

it('muestra los cinco links de seccion en la navegacion publica del home', function () {
    $edicion = crearEdicionDePrueba('Edicion Activa');

    $html = $this->get(route('home'))->getContent();
    $nav = navPublica($html);

    expect(substr_count($html, 'id="nav-principal"'))->toBe(1)
        ->and($html)->toContain('aria-label="Secciones"');

    foreach (['Inicio', 'Partidos', 'Posiciones', 'Goleadores', 'Finales'] as $seccion) {
        expect(linkDeSeccion($nav, $seccion))->not->toBeNull();
    }

    expect(linkDeSeccion($nav, 'Partidos'))->toContain('idEdicion='.$edicion->id)
        ->and(linkDeSeccion($nav, 'Posiciones'))->toContain('idEdicion='.$edicion->id)
        ->and(linkDeSeccion($nav, 'Goleadores'))->toContain('idEdicion='.$edicion->id)
        ->and(linkDeSeccion($nav, 'Finales'))->toContain('idEdicion='.$edicion->id);
});

it('resuelve por fallback del composer la edicion mas reciente cuando el controlador no la pasa', function () {
    Edicion::create(['nombre' => 'Edicion Antigua']);
    $reciente = crearEdicionDePrueba('Edicion Reciente');

    $nav = navPublica($this->get(route('fixture'))->getContent());

    expect(linkDeSeccion($nav, 'Partidos'))->toContain('idEdicion='.$reciente->id)
        ->and(linkDeSeccion($nav, 'Inicio'))->toContain('idEdicion='.$reciente->id)
        ->and(linkDeSeccion($nav, 'Posiciones'))->toContain('idEdicion='.$reciente->id);
});

it('no incluye idCategoria en el link de posiciones de la navegacion', function () {
    crearEdicionDePrueba('Edicion Posiciones');

    $nav = navPublica($this->get(route('home'))->getContent());

    expect(linkDeSeccion($nav, 'Posiciones'))->not->toBeNull()
        ->and(linkDeSeccion($nav, 'Posiciones'))->not->toContain('idCategoria');
});

it('marca con aria-current solo el link de partidos dentro de la vista fixture', function () {
    $edicion = crearEdicionDePrueba('Edicion Fixture');

    $nav = navPublica($this->get(route('fixture', ['idEdicion' => $edicion->id]))->getContent());

    expect(preg_match_all('/<a\b[^>]*aria-current="page"/', $nav))->toBe(1);

    expect(linkDeSeccion($nav, 'Partidos'))->toContain('aria-current="page"');

    foreach (['Inicio', 'Posiciones', 'Goleadores', 'Finales'] as $seccion) {
        expect(linkDeSeccion($nav, $seccion))->not->toContain('aria-current');
    }
});

it('marca solo el link de inicio con aria-current en el home', function () {
    crearEdicionDePrueba('Edicion Home');

    $nav = navPublica($this->get(route('home'))->getContent());

    expect(preg_match_all('/<a\b[^>]*aria-current="page"/', $nav))->toBe(1);

    expect(linkDeSeccion($nav, 'Inicio'))->toContain('aria-current="page"');

    foreach (['Partidos', 'Posiciones', 'Goleadores', 'Finales'] as $seccion) {
        expect(linkDeSeccion($nav, $seccion))->not->toContain('aria-current');
    }
});

it('usa la edicion explicita del controlador sin pisarla con la ultima edicion', function () {
    $vieja = crearEdicionDePrueba('Edicion Vieja');
    $reciente = crearEdicionDePrueba('Edicion Reciente Explicita');

    $nav = navPublica($this->get(route('fixture', ['idEdicion' => $vieja->id]))->getContent());

    expect(linkDeSeccion($nav, 'Partidos'))->toContain('idEdicion='.$vieja->id)
        ->and(linkDeSeccion($nav, 'Partidos'))->not->toContain('idEdicion='.$reciente->id)
        ->and(linkDeSeccion($nav, 'Finales'))->toContain('idEdicion='.$vieja->id);
});

it('muestra las opciones de navegacion correspondientes al rol del usuario', function () {
    crearEdicionDePrueba('Edicion Roles');
    $usuario = User::factory()->create(['name' => 'Jugador Prueba']);
    $admin = User::factory()->create(['name' => 'Admin Prueba', 'rol' => 'admin']);

    $navInvitado = navPublica($this->get(route('home'))->getContent());
    expect($navInvitado)->toContain('Iniciar sesión')
        ->and($navInvitado)->not->toContain('Perfil')
        ->and($navInvitado)->not->toContain('Panel de administración');

    $navUsuario = navPublica($this->actingAs($usuario)->get(route('home'))->getContent());
    expect($navUsuario)->toContain('Jugador Prueba')
        ->and($navUsuario)->toContain('Perfil')
        ->and($navUsuario)->not->toContain('Iniciar sesión')
        ->and($navUsuario)->not->toContain('Panel de administración');

    $navAdmin = navPublica($this->actingAs($admin)->get(route('home'))->getContent());
    expect($navAdmin)->toContain('Perfil')
        ->and($navAdmin)->toContain('Panel de administración');
});

it('responde correctamente en home y fixture con una edicion valida', function () {
    $edicion = crearEdicionDePrueba('Edicion Viva');

    $this->get(route('home'))->assertOk();
    $this->get(route('fixture', ['idEdicion' => $edicion->id]))->assertOk();
});

it('carga la foto de google sin referer y conserva la inicial si la foto falla', function () {
    crearEdicionDePrueba('Edicion Avatar');
    $usuario = User::factory()->create(['name' => 'Facundo Prueba']);
    $usuario->forceFill(['google_avatar' => 'https://lh3.googleusercontent.com/a/foto-de-prueba'])->save();

    $nav = navPublica($this->actingAs($usuario)->get(route('home'))->getContent());

    expect($nav)->toContain('src="https://lh3.googleusercontent.com/a/foto-de-prueba"')
        ->and($nav)->toContain('referrerpolicy="no-referrer"')
        ->and($nav)->toMatch('/onerror="[^"]*nextElementSibling[^"]*"/')
        ->and($nav)->toMatch('/<span[^>]*hidden[^>]*>\s*F\s*<\/span>/');
});

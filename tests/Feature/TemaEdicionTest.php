<?php

// T2 (S1, S2, S5): mecanismo de temas por edición. La edición guarda un slug
// (`tema`) que resuelve `resources/views/temas/{tema}` antes que la vista
// normal, con una entrada CSS propia en Vite y el panel siempre sin tema.
// Los fixtures viven en tests/Fixtures/temas para no mezclarse con los temas
// reales de resources/views/temas.

use App\Models\Edicion;
use App\Models\User;
use App\Services\TemaEdicionService;
use Illuminate\Foundation\Vite;

function temaEdicionFixtures(): void
{
    config([
        'temas.ruta_vistas' => base_path('tests/Fixtures/temas'),
        'temas.ruta_css' => 'tests/Fixtures/temas',
    ]);
}

function temaEdicionAdmin(): User
{
    return User::factory()->create([
        'rol' => 'admin',
        'email_verified_at' => now(),
    ]);
}

/**
 * Encabezados de CSRF que usan los tests del panel para POST/PATCH.
 *
 * @return array{0: array<string, string>, 1: array<string, string>}
 */
function temaEdicionCsrf(): array
{
    return [
        ['_token' => 'token-csrf-tema-edicion'],
        ['X-CSRF-TOKEN' => 'token-csrf-tema-edicion'],
    ];
}

it('lista solo las carpetas de temas con slug válido', function () {
    temaEdicionFixtures();

    expect(app(TemaEdicionService::class)->temasDisponibles())
        ->toBe(['prueba', 'sin-css', 'tema-con-css']);
});

it('resuelve el tema solo cuando el slug es válido y la carpeta existe', function (array $atributos, ?string $esperado) {
    temaEdicionFixtures();

    expect(app(TemaEdicionService::class)->temaDe(new Edicion($atributos)))->toBe($esperado);
})->with([
    'tema existente' => [['tema' => 'prueba'], 'prueba'],
    'sin tema' => [[], null],
    'slug inexistente' => [['tema' => 'no-existe'], null],
    'intento de path traversal' => [['tema' => '../prueba'], null],
    'slug con mayúsculas' => [['tema' => 'Prueba'], null],
]);

it('no resuelve tema cuando no hay edición', function () {
    temaEdicionFixtures();

    expect(app(TemaEdicionService::class)->temaDe(null))->toBeNull();
});

it('devuelve la entrada css del tema solo cuando el archivo de estilo existe', function () {
    temaEdicionFixtures();
    $servicio = app(TemaEdicionService::class);

    expect($servicio->cssDe('tema-con-css'))->toBe('tests/Fixtures/temas/tema-con-css.css')
        ->and($servicio->cssDe('sin-css'))->toBeNull()
        ->and($servicio->cssDe('../temas/tema-con-css'))->toBeNull()
        ->and($servicio->cssDe('no-existe'))->toBeNull()
        ->and($servicio->cssDe(null))->toBeNull();
});

it('renderiza la vista del tema de la edición más reciente en la home', function () {
    temaEdicionFixtures();
    Edicion::create(['nombre' => 'Edición con tema', 'tema' => 'prueba']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('TEMA PRUEBA - HOME');
});

it('renderiza el diseño actual cuando la edición no tiene tema', function () {
    temaEdicionFixtures();
    Edicion::create(['nombre' => 'Edición sin tema']);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('TEMA PRUEBA - HOME')
        ->and($html)->toContain('tm-home');
});

it('respeta el idEdicion de la URL aunque la última edición tenga tema', function () {
    temaEdicionFixtures();
    $anterior = Edicion::create(['nombre' => 'Edición anterior']);
    Edicion::create(['nombre' => 'Edición más reciente con tema', 'tema' => 'prueba']);

    expect($this->get('/')->assertOk()->getContent())->toContain('TEMA PRUEBA - HOME');

    $html = $this->get('/?idEdicion='.$anterior->id)->assertOk()->getContent();

    expect($html)->not->toContain('TEMA PRUEBA - HOME')
        ->and($html)->toContain('tm-home');
});

it('no arrastra las vistas del tema de una request anterior al cambiar de tema', function () {
    temaEdicionFixtures();
    $conHome = Edicion::create(['nombre' => 'Edición con home propia', 'tema' => 'prueba']);
    $sinHome = Edicion::create(['nombre' => 'Edición sin home propia', 'tema' => 'sin-css']);

    expect($this->get('/?idEdicion='.$conHome->id)->assertOk()->getContent())->toContain('TEMA PRUEBA - HOME');

    $html = $this->get('/?idEdicion='.$sinHome->id)->assertOk()->getContent();

    expect($html)->not->toContain('TEMA PRUEBA - HOME')
        ->and($html)->toContain('tm-home')
        ->and($this->get('/?idEdicion='.$conHome->id)->assertOk()->getContent())->toContain('TEMA PRUEBA - HOME');
});

it('cae al diseño actual con un slug inexistente o inválido', function (string $tema) {
    temaEdicionFixtures();
    Edicion::create(['nombre' => 'Edición con slug inválido', 'tema' => $tema]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('TEMA PRUEBA - HOME')
        ->and($html)->toContain('tm-home');
})->with([
    'inexistente' => 'no-existe',
    'path traversal' => '../x',
]);

it('no aplica el tema en las rutas del panel', function () {
    temaEdicionFixtures();
    Edicion::create(['nombre' => 'Edición con tema', 'tema' => 'prueba']);
    $admin = temaEdicionAdmin();

    // La home temática prepende la carpeta del tema al finder del proceso.
    expect($this->get('/')->assertOk()->getContent())->toContain('TEMA PRUEBA - HOME');

    $html = $this->actingAs($admin)->get(route('edicion.index'))->assertOk()->getContent();

    expect($html)->not->toContain('TEMA PRUEBA - PANEL')
        ->and($html)->not->toContain('TEMA PRUEBA - HOME')
        ->and($html)->toContain('Ediciones');
});

it('muestra el selector de diseño con los temas disponibles y la opción actual', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();

    $html = $this->actingAs($admin)->get(route('edicion.create'))->assertOk()->getContent();

    expect($html)->toContain('Diseño del sitio')
        ->and($html)->toContain('name="tema"')
        ->and($html)->toContain('Diseño actual (Mitai)')
        ->and($html)->toContain('value="prueba"')
        ->and($html)->toContain('value="tema-con-css"');
});

it('guarda el tema elegido desde el formulario del panel', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->post(route('edicion.store'), [
            'nombre' => 'Edición con tema guardado',
            'jugadores_por_planilla' => 18,
            'tema' => 'prueba',
        ])->assertRedirect(route('edicion.index'));

    expect(Edicion::where('nombre', 'Edición con tema guardado')->value('tema'))->toBe('prueba');
});

it('rechaza un tema inexistente al guardar la edición', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->post(route('edicion.store'), [
            'nombre' => 'Edición con tema inválido',
            'jugadores_por_planilla' => 18,
            'tema' => 'no-existe',
        ])->assertSessionHasErrors(['tema']);

    expect(Edicion::where('nombre', 'Edición con tema inválido')->exists())->toBeFalse();
});

it('sigue creando una edición sin tema cuando el formulario no lo envía', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->post(route('edicion.store'), [
            'nombre' => 'Edición sin tema enviado',
            'jugadores_por_planilla' => 18,
        ])->assertRedirect(route('edicion.index'));

    $edicion = Edicion::where('nombre', 'Edición sin tema enviado')->first();

    expect($edicion)->not->toBeNull()
        ->and($edicion->tema)->toBeNull();
});

it('sigue actualizando el nombre de una edición sin tema', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();
    $edicion = Edicion::create(['nombre' => 'Edición a editar', 'jugadores_por_planilla' => 18]);

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->patch(route('edicion.update', $edicion), [
            'nombre' => 'Edición editada',
            'jugadores_por_planilla' => 20,
        ])->assertRedirect();

    $edicion->refresh();

    expect($edicion->nombre)->toBe('Edición editada')
        ->and($edicion->jugadores_por_planilla)->toBe(20)
        ->and($edicion->tema)->toBeNull();
});

it('conserva el tema de la edición cuando la actualización no lo envía', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();
    $edicion = Edicion::create(['nombre' => 'Edición con tema a editar', 'jugadores_por_planilla' => 18, 'tema' => 'prueba']);

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->patch(route('edicion.update', $edicion), [
            'nombre' => 'Edición con tema editada',
            'jugadores_por_planilla' => 20,
        ])->assertRedirect();

    $edicion->refresh();

    expect($edicion->nombre)->toBe('Edición con tema editada')
        ->and($edicion->tema)->toBe('prueba');
});

it('quita el tema cuando el formulario elige el diseño actual', function () {
    temaEdicionFixtures();
    $admin = temaEdicionAdmin();
    [$sesion, $headers] = temaEdicionCsrf();
    $edicion = Edicion::create(['nombre' => 'Edición que vuelve al diseño', 'jugadores_por_planilla' => 18, 'tema' => 'prueba']);

    $this->actingAs($admin)
        ->withSession($sesion)
        ->withHeaders($headers)
        ->patch(route('edicion.update', $edicion), [
            'nombre' => 'Edición que vuelve al diseño',
            'jugadores_por_planilla' => 18,
            'tema' => '',
        ])->assertRedirect();

    expect($edicion->refresh()->tema)->toBeNull();
});

it('incluye el css del tema en el head solo cuando el archivo de estilo existe', function (string $tema, bool $incluye) {
    temaEdicionFixtures();
    Edicion::create(['nombre' => 'Edición con tema css', 'tema' => $tema]);

    $espia = new class
    {
        /** @var array<int, string> */
        public array $entradas = [];

        public function __invoke($entradas, $buildDirectory = null): string
        {
            $this->entradas = collect($entradas)->values()->all();

            return '';
        }
    };
    $this->app->instance(Vite::class, $espia);

    $this->get('/')->assertOk();

    $cssTema = 'tests/Fixtures/temas/'.$tema.'.css';

    expect($espia->entradas[0])->toBe('resources/css/app.css')
        ->and($espia->entradas)->toContain('resources/js/welcome.js')
        ->and(in_array($cssTema, $espia->entradas, true))->toBe($incluye);

    if ($incluye) {
        // El CSS del tema se suma justo después del CSS base.
        expect($espia->entradas[1])->toBe($cssTema);
    }
})->with([
    'con archivo css' => ['tema-con-css', true],
    'sin archivo css' => ['sin-css', false],
]);

/**
 * Carpeta temporal (fuera del repo) con entradas JS de tema para las pruebas.
 *
 * @param  array<int, string>  $temas
 */
function temaEdicionCarpetaJs(array $temas): string
{
    $carpeta = sys_get_temp_dir().'/mitai-temas-js-'.bin2hex(random_bytes(6));
    mkdir($carpeta, 0777, true);

    foreach ($temas as $tema) {
        file_put_contents($carpeta.'/'.$tema.'.js', '// '.$tema);
    }

    return $carpeta;
}

function temaEdicionBorrarCarpeta(string $carpeta): void
{
    if (! is_dir($carpeta)) {
        return;
    }

    foreach (glob($carpeta.'/*') ?: [] as $archivo) {
        if (is_file($archivo)) {
            unlink($archivo);
        }
    }

    rmdir($carpeta);
}

/**
 * Espía de Vite que guarda las entradas pedidas por @vite sin compilar nada.
 */
function temaEdicionEspiaVite(): object
{
    $espia = new class
    {
        /** @var array<int, string> */
        public array $entradas = [];

        public function __invoke($entradas, $buildDirectory = null): string
        {
            $this->entradas = collect($entradas)->values()->all();

            return '';
        }
    };

    app()->instance(Vite::class, $espia);

    return $espia;
}

it('devuelve la entrada js del tema solo cuando el archivo js existe', function () {
    temaEdicionFixtures();
    $carpeta = temaEdicionCarpetaJs(['tema-con-css']);
    config(['temas.ruta_js' => $carpeta]);

    try {
        $servicio = app(TemaEdicionService::class);

        expect($servicio->jsDe('tema-con-css'))->toBe($carpeta.'/tema-con-css.js')
            ->and($servicio->jsDe('sin-css'))->toBeNull()
            ->and($servicio->jsDe('../temas/tema-con-css'))->toBeNull()
            ->and($servicio->jsDe('no-existe'))->toBeNull()
            ->and($servicio->jsDe(null))->toBeNull();
    } finally {
        temaEdicionBorrarCarpeta($carpeta);
    }
});

it('incluye el js del tema en el head después del css solo cuando el archivo js existe', function (string $tema, bool $incluye) {
    temaEdicionFixtures();
    $carpeta = temaEdicionCarpetaJs(['tema-con-css']);
    config(['temas.ruta_js' => $carpeta]);
    Edicion::create(['nombre' => 'Edición con tema js', 'tema' => $tema]);
    $espia = temaEdicionEspiaVite();

    try {
        $this->get('/')->assertOk();
    } finally {
        temaEdicionBorrarCarpeta($carpeta);
    }

    $cssTema = 'tests/Fixtures/temas/'.$tema.'.css';
    $jsTema = $carpeta.'/'.$tema.'.js';
    $tieneCss = is_file(base_path($cssTema));

    expect($espia->entradas[0])->toBe('resources/css/app.css')
        ->and($espia->entradas)->toContain('resources/js/welcome.js')
        ->and(in_array($jsTema, $espia->entradas, true))->toBe($incluye);

    if ($incluye) {
        // El JS del tema va después del CSS del tema (o del CSS base si no hay CSS propio).
        expect($espia->entradas[2])->toBe($jsTema)
            ->and($espia->entradas[1])->toBe($tieneCss ? $cssTema : 'resources/js/app.js');
    }
})->with([
    'con archivo js' => ['tema-con-css', true],
    'sin archivo js' => ['sin-css', false],
]);

it('nunca incluye el js del tema en las rutas del panel', function () {
    temaEdicionFixtures();
    $carpeta = temaEdicionCarpetaJs(['tema-con-css']);
    config(['temas.ruta_js' => $carpeta]);
    Edicion::create(['nombre' => 'Edición con tema js', 'tema' => 'tema-con-css']);
    $admin = temaEdicionAdmin();
    $espia = temaEdicionEspiaVite();

    try {
        $this->actingAs($admin)->get(route('edicion.index'))->assertOk();
    } finally {
        temaEdicionBorrarCarpeta($carpeta);
    }

    expect($espia->entradas)->not->toContain($carpeta.'/tema-con-css.js')
        ->and($espia->entradas)->not->toContain('tests/Fixtures/temas/tema-con-css.css')
        ->and($espia->entradas)->toContain('resources/js/admin/admin.js');
});

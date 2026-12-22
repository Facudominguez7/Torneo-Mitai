<?php

// Con varias visitas a la vez el hosting rechaza conexiones a la base ("[2002]
// Operation not permitted"). Las páginas públicas se guardan un minuto para quien
// no inició sesión y, si la base falla, se muestra la última versión buena.

use App\Http\Middleware\GuardarPaginaPublica;
use App\Models\Edicion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;

beforeEach(function () {
    config(['cache.stores.paginas.driver' => 'array', 'cache.paginas_segundos' => 60]);
    Cache::store('paginas')->flush();
    $this->edicion = Edicion::create(['nombre' => 'Edición Guardada', 'jugadores_por_planilla' => 18]);
});

function sinBase(): void
{
    DB::connection()->setPdo(fn () => throw new PDOException('SQLSTATE[HY000] [2002] Operation not permitted'));
    DB::connection()->setReadPdo(null);
}

it('atiende la segunda visita sin hacer consultas', function (string $ruta) {
    $url = route($ruta, ['idEdicion' => $this->edicion->id]);
    $primera = $this->get($url)->assertOk()->assertHeaderMissing('X-Pagina');

    DB::enableQueryLog();
    $segunda = $this->get($url)->assertOk()->assertHeader('X-Pagina', 'guardada');

    expect(DB::getQueryLog())->toBe([])
        ->and($segunda->headers->get('Content-Type'))->toBe($primera->headers->get('Content-Type'))
        ->and($segunda->getContent())->toBe($primera->getContent());
})->with(['home', 'fixture', 'tabla-posiciones', 'tabla-goleadores', 'tabla-vallas', 'instancias-finales', 'campeones', 'subcampeones', 'goleadores', 'vallas']);

it('guarda también los datos del equipo elegido, que son iguales para todos', function () {
    $url = route('equipo-seguido', ['nombre' => 'Los Ñandúes "A"', 'idEdicion' => $this->edicion->id, 'detalle' => 1]);
    $primera = $this->getJson($url)->assertOk();

    DB::enableQueryLog();
    $this->getJson($url)->assertOk()->assertHeader('X-Pagina', 'guardada')
        ->assertHeader('Content-Type', 'application/json')->assertExactJson($primera->json());
    expect(DB::getQueryLog())->toBe([]);

    $this->getJson(route('equipo-seguido', ['nombre' => 'Otro', 'idEdicion' => $this->edicion->id, 'detalle' => 1]))
        ->assertHeaderMissing('X-Pagina');
});

it('guarda la tabla del grupo que abre el inicio', function () {
    $url = route('tabla-posiciones', ['idEdicion' => $this->edicion->id, 'idGrupo' => 7]);
    $this->get($url)->assertOk();
    $this->get($url)->assertOk()->assertHeader('X-Pagina', 'guardada');
});

it('vuelve a armar la página después de un minuto', function () {
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $this->get($url)->assertSee('Edición Guardada');
    DB::table('ediciones')->update(['nombre' => 'Nombre Nuevo']);

    $this->travel(59)->seconds();
    $this->get($url)->assertSee('Edición Guardada')->assertDontSee('Nombre Nuevo');

    $this->travel(2)->seconds();
    $this->get($url)->assertSee('Nombre Nuevo')->assertHeaderMissing('X-Pagina');
});

it('muestra la última versión buena si la base rechaza la conexión', function () {
    $url = route('fixture', ['idEdicion' => $this->edicion->id]);
    $this->get($url)->assertOk();
    $this->travel(10)->minutes();
    $pdo = DB::connection()->getRawPdo();
    sinBase();

    try {
        $this->get($url)->assertOk()->assertSee('Edición Guardada')->assertHeader('X-Pagina', 'vencida');
        $this->get(route('campeones', ['idEdicion' => $this->edicion->id]))->assertInternalServerError();
    } finally {
        DB::connection()->setPdo($pdo)->setReadPdo($pdo);
    }
});

it('mientras otra visita rearma la página, muestra la vencida sin esperar', function () {
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $this->get($url);
    $clave = GuardarPaginaPublica::clave(Request::create($url));
    $this->travel(2)->minutes();
    $otra = Cache::store('paginas')->lock($clave.':armando', 30);
    $otra->get();

    $this->get($url)->assertOk()->assertHeader('X-Pagina', 'vencida');
});

it('pone el token de cada visitante y nunca guarda uno ajeno', function () {
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $this->withSession(['_token' => str_repeat('a', 40)])->get($url)->assertSee(str_repeat('a', 40));

    $segunda = $this->withSession(['_token' => str_repeat('b', 40)])->get($url)->assertHeader('X-Pagina', 'guardada')->getContent();

    expect(substr_count($segunda, str_repeat('b', 40)))->toBeGreaterThanOrEqual(2)
        ->and($segunda)->not->toContain(str_repeat('a', 40));
});

it('no comparte la página de quien inició sesión ni le muestra la guardada', function () {
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $persona = User::factory()->create(['name' => 'Persona Privada']);

    $this->actingAs($persona)->get($url)->assertSee('Persona Privada');
    auth()->logout();
    $this->get($url)->assertDontSee('Persona Privada')->assertHeaderMissing('X-Pagina');
    $this->actingAs($persona)->get($url)->assertSee('Persona Privada')->assertHeaderMissing('X-Pagina');
});

it('no guarda páginas con avisos, búsquedas libres ni parámetros desconocidos', function () {
    $edicion = $this->edicion->id;
    $this->withSession(['_flash' => ['new' => [], 'old' => ['success']], 'success' => 'Aviso de una sola persona'])
        ->get(route('home', ['idEdicion' => $edicion]))->assertSee('Aviso de una sola persona');
    $this->flushSession();
    $this->get(route('home', ['idEdicion' => $edicion]))->assertDontSee('Aviso de una sola persona')->assertHeaderMissing('X-Pagina');

    foreach ([['search_value' => 'ana'], ['otro' => '1'], ['idCategoria' => ['1']], ['idCategoria' => "1'"]] as $extra) {
        $url = route('tabla-goleadores', ['idEdicion' => $edicion] + $extra);
        $this->get($url);
        $this->get($url)->assertHeaderMissing('X-Pagina');
    }
});

it('limita cuántas páginas distintas se suman por hora, sin dejar de atender', function () {
    Cache::store('paginas')->put('nuevas:'.now()->format('YmdH'), 500, 3600);
    $url = route('home', ['idEdicion' => $this->edicion->id]);

    $this->get($url)->assertOk();
    $this->get($url)->assertOk()->assertHeaderMissing('X-Pagina');

    $this->travel(1)->hours();
    $this->get($url);
    $this->get($url)->assertHeader('X-Pagina', 'guardada');
});

it('sin nada guardado espera a la visita que está armando la página', function () {
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $clave = GuardarPaginaPublica::clave(Request::create($url));
    Cache::store('paginas')->lock($clave.':armando', 30)->get();
    Sleep::fake();
    Sleep::whenFakingSleep(fn () => Cache::store('paginas')->put($clave, ['html' => 'armada por otra visita', 'tipo' => 'text/html', 'hora' => now()->getTimestamp()], 60));

    $this->get($url)->assertOk()->assertSee('armada por otra visita');
    Sleep::assertSleptTimes(1);
});

it('se puede apagar por configuración', function () {
    config(['cache.paginas_segundos' => 0]);
    $url = route('home', ['idEdicion' => $this->edicion->id]);
    $this->get($url);
    $this->get($url)->assertHeaderMissing('X-Pagina');
});

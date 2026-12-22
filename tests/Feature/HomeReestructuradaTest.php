<?php

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\EquipoEdicion;
use App\Models\Fecha;
use App\Models\Grupo;
use App\Models\Partido;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

// Helpers con prefijo propio: las funciones de Pest son globales entre archivos
// del mismo run y no pueden redeclararse (convención de FixtureExploradorVistaTest).
function homeBase(): array
{
    $edicion = Edicion::create(['nombre' => 'Edicion Home Reestructurada']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 14']);
    $grupo = Grupo::create(['idCategoria' => $categoria->id, 'idEdicion' => $edicion->id, 'nombre' => 'Grupo A']);

    return compact('edicion', 'categoria', 'grupo');
}

function homeFecha(array $contexto, string $nombre): Fecha
{
    return Fecha::create([
        'idCategoria' => $contexto['categoria']->id,
        'idEdicion' => $contexto['edicion']->id,
        'nombre' => $nombre,
    ]);
}

function homePartido(
    array $contexto,
    Fecha $fecha,
    string $horario,
    string $local = 'Leones del Norte',
    string $visitante = 'Tigres del Sur',
    int $jugado = 0,
    ?int $golesLocal = null,
    ?int $golesVisitante = null,
    ?int $idGrupo = 0,
): Partido {
    $equipoLocal = Equipo::create([
        'idCategoria' => $contexto['categoria']->id,
        'idEdicion' => $contexto['edicion']->id,
        'nombre' => $local,
        'foto' => 'local.png',
    ]);
    $equipoVisitante = Equipo::create([
        'idCategoria' => $contexto['categoria']->id,
        'idEdicion' => $contexto['edicion']->id,
        'nombre' => $visitante,
        'foto' => 'visita.png',
    ]);

    return Partido::create([
        'idCategoria' => $contexto['categoria']->id,
        'idFechas' => $fecha->id,
        'idEquipoLocal' => $equipoLocal->id,
        'idEquipoVisitante' => $equipoVisitante->id,
        'idGrupo' => $idGrupo === 0 ? $contexto['grupo']->id : $idGrupo,
        'idEdicion' => $contexto['edicion']->id,
        'golesEquipoLocal' => $jugado === 1 ? $golesLocal : null,
        'golesEquipoVisitante' => $jugado === 1 ? $golesVisitante : null,
        'horario_datetime' => $horario,
        'cancha' => 1,
        'jugado' => $jugado,
    ]);
}

function ordenEnHtml(string $html, array $marcadores): bool
{
    $posicion = 0;
    $html = (string) preg_replace('/\s+/u', ' ', $html);

    foreach ($marcadores as $marcador) {
        $marcador = (string) preg_replace('/\s+/u', ' ', $marcador);
        $siguiente = mb_strpos($html, $marcador, $posicion);
        if ($siguiente === false) {
            return false;
        }
        $posicion = $siguiente + 1;
    }

    return true;
}

describe('home del diseño único', function () {
    it('renderiza los bloques en el orden del diseño', function () {
        $contexto = homeBase();
        $futura = homeFecha($contexto, 'Fecha 2');
        homePartido($contexto, $futura, now()->addDays(2)->format('Y-m-d H:i:s'));
        Equipo::create([
            'idCategoria' => $contexto['categoria']->id,
            'idEdicion' => $contexto['edicion']->id,
            'nombre' => 'Equipo Jerarquia',
            'foto' => 'equipo.png',
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        expect(ordenEnHtml($html, [
            '¿De qué equipo sos?',
            'Partidos y tablas',
            'Premios de la edición',
            'id="avisos-por-correo"',
        ]))->toBeTrue();
    });

    it('mantiene el buscador cerrado con sus datos y los controles de apariencia disponibles', function () {
        $contexto = homeBase();
        Equipo::create([
            'idCategoria' => $contexto['categoria']->id,
            'idEdicion' => $contexto['edicion']->id,
            'nombre' => 'Equipo Buscador',
            'foto' => 'equipo.png',
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        expect($html)->toMatch('/<dialog[^>]*id="ce-elegir"(?![^>]*\bopen\b)[^>]*>/')
            ->and($html)->toContain('id="ce-elegir-buscar"')
            ->and($html)->toContain('id="ce-equipos"')
            ->and($html)->toContain('id="btn-tema"')
            ->and($html)->toContain('role="switch"')
            ->and($html)->toContain('id="ce-opaco"');
    });

    it('expone fotos de equipos directos y heredados en los datos del buscador', function () {
        $contexto = homeBase();
        $otraEdicion = Edicion::create(['nombre' => 'Edicion anterior']);
        $directo = Equipo::create([
            'idCategoria' => $contexto['categoria']->id,
            'idEdicion' => $contexto['edicion']->id,
            'nombre' => 'Equipo compartido',
            'foto' => 'directo.png',
        ]);
        $heredado = Equipo::create([
            'idCategoria' => $contexto['categoria']->id,
            'idEdicion' => $otraEdicion->id,
            'nombre' => 'Equipo compartido',
            'foto' => 'heredado.png',
        ]);
        EquipoEdicion::create([
            'idEquipo' => $heredado->id,
            'idEdicion' => $contexto['edicion']->id,
            'idCategoria' => $contexto['categoria']->id,
            'golesContra' => 0,
        ]);

        $html = $this->get(route('home', ['idEdicion' => $contexto['edicion']->id]))->assertOk()->getContent();
        expect(preg_match('/<script\b[^>]*\bid="ce-equipos"[^>]*>(.*?)<\/script>/s', $html, $coincidencias))->toBe(1);
        $participantes = json_decode($coincidencias[1], true, 512, JSON_THROW_ON_ERROR);

        $fotosPorEquipo = array_column($participantes, 'foto', 'id');

        expect($participantes)->toHaveCount(2)
            ->and($fotosPorEquipo)->toHaveCount(2)
            ->and($fotosPorEquipo[$directo->id])->toBe('directo.png')
            ->and($fotosPorEquipo[$heredado->id])->toBe('heredado.png');
    });

    it('recuerda la edición elegida en el menú de ediciones', function () {
        $contexto = homeBase();
        homePartido($contexto, homeFecha($contexto, 'Fecha 2'), now()->addDays(2)->format('Y-m-d H:i:s'));

        $html = $this->get(route('home', ['idEdicion' => $contexto['edicion']->id]))->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new DOMXPath($dom);
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';
        $enlace = $menu.'//a[@href="'.route('home', ['idEdicion' => $contexto['edicion']->id]).'"]';

        expect($xpath->query($menu.'/summary[contains(., "'.$contexto['edicion']->nombre.'")]')->length)->toBe(1)
            ->and($xpath->query($enlace.'[@aria-current="true"]')->length)->toBe(1);
    });

    it('renderiza el menú de ediciones como enlaces navegables sin JavaScript', function () {
        $contexto = homeBase();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new DOMXPath($dom);
        $menu = '//header[@id="nav-principal"]//details[@data-ce-menu]';

        expect($xpath->query($menu)->length)->toBeGreaterThanOrEqual(1)
            ->and($xpath->query($menu.'//a[@href="'.route('home', ['idEdicion' => $contexto['edicion']->id]).'"]')->length)->toBe(1);
    });

    it('no contiene la prosa institucional ni los ctas duplicados eliminados', function () {
        homeBase();

        $html = $this->get(route('home'))->assertOk()->getContent();

        expect($html)->not->toContain(...[
            'fútbol formativo',
            'Viví la pasión',
            'Descubrí fixtures actualizados',
            'Actualización en vivo',
            'Formación y valores',
            'Fase de Grupos',
            'Goleadores al día',
            'Vallas al día',
            'Organizá tu experiencia',
            'Tablas actualizadas',
            'Comparte emociones',
            'Elegí la edición para filtrar',
            'Ingresá en segundos',
            'Ver todo el fixture',
            'legado del torneo',
            'Recorré a los protagonistas',
            'Reviví los equipos que levantaron la copa',
            'Los equipos que dejaron todo',
            'Los arqueros que brillan',
            'Reviví a los máximos artilleros',
            'Podio',
            'Defensa',
            'Ataque',
            'Seguinos en redes',
            'Formando talentos con pasión',
            'Sobre el torneo',
            'Mita\'í reúne a cientos de chicos',
        ]);
    });

    it('ofrece un único acceso al fixture desde el contenido, además de la navegación', function () {
        $contexto = homeBase();
        $futura = homeFecha($contexto, 'Fecha 2');
        homePartido($contexto, $futura, now()->addDays(2)->format('Y-m-d H:i:s'));

        $html = $this->get(route('home'))->assertOk()->getContent();
        $sinNav = trim((string) preg_replace('/<nav\b.*?<\/nav>/s', '', $html));
        $urlFixture = route('fixture', ['idEdicion' => $contexto['edicion']->id]);

        expect(preg_match_all('/href="'.preg_quote($urlFixture, '/').'"/', $sinNav))->toBe(1);
    });

    it('expone los accesos del torneo con la edición activa', function () {
        $contexto = homeBase();
        homePartido($contexto, homeFecha($contexto, 'Fecha 2'), now()->addDays(2)->format('Y-m-d H:i:s'));

        $html = $this->get(route('home'))->assertOk()->getContent();

        expect($html)->toContain(route('tabla-posiciones', ['idEdicion' => $contexto['edicion']->id]));
        expect($html)->toContain(route('tabla-goleadores', ['idEdicion' => $contexto['edicion']->id]));
        expect($html)->toContain(route('instancias-finales', ['idEdicion' => $contexto['edicion']->id]));
        expect($html)->toContain(route('tabla-vallas', ['idEdicion' => $contexto['edicion']->id]));
    });

    it('muestra los mismos bloques para guest y para admin', function () {
        $contexto = homeBase();
        $futura = homeFecha($contexto, 'Fecha 2');
        homePartido($contexto, $futura, now()->addDays(2)->format('Y-m-d H:i:s'));
        Equipo::create([
            'idCategoria' => $contexto['categoria']->id,
            'idEdicion' => $contexto['edicion']->id,
            'nombre' => 'Equipo Roles',
            'foto' => 'equipo.png',
        ]);

        $marcadores = [
            '¿De qué equipo sos?',
            'Partidos y tablas',
            'Premios de la edición',
            'id="avisos-por-correo"',
        ];

        $guest = $this->get(route('home'))->assertOk()->getContent();

        $admin = User::forceCreate([
            'name' => 'Admin Home',
            'email' => 'admin-home@test.local',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $admin->forceFill(['rol' => 'admin'])->save();

        $adminHtml = $this->actingAs($admin)->get(route('home'))->assertOk()->getContent();

        foreach (['guest' => $guest, 'admin' => $adminHtml] as $rol => $html) {
            expect(ordenEnHtml($html, $marcadores))->toBeTrue($rol);
        }
    });
});

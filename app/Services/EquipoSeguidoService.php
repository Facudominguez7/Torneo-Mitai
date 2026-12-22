<?php

namespace App\Services;

use App\Models\Equipo;
use App\Models\InstanciaFinal;
use App\Models\Partido;
use App\Models\TablaGoleador;
use App\Models\TablaPosicion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EquipoSeguidoService
{
    public function __construct(
        private readonly EquiposDeEdicionService $equiposDeEdicion,
    ) {}

    /**
     * Resuelve el equipo por nombre dentro de una edición y arma el payload
     * del endpoint público: próximo partido, último resultado y accesos a
     * fixture y tabla de posiciones. Nunca falla por falta de partidos.
     *
     * La resolución usa el padrón de participantes de la edición (unión de
     * equipo_ediciones y equipos.idEdicion), así un equipo heredado de otra
     * edición también resuelve. La edición pedida gobierna partidos, links y
     * la categoría devuelta: los atributos del modelo pueden apuntar a la
     * edición de origen del equipo.
     *
     * Enmienda #100: si llega idCategoria, la resolución se restringe a esa
     * categoría de la edición; sin ella se conserva el primer match por id
     * (retrocompatible).
     *
     * Con detalle suma lo que muestra el inicio del tema color-del-equipo:
     * últimos partidos (finales incluidas), tabla y goleadores.
     */
    public function resolver(string $nombre, int $idEdicion, ?int $idCategoria = null, bool $conDetalle = false): array
    {
        $participante = $this->resolverParticipante($nombre, $idEdicion, $idCategoria);

        if ($participante === null) {
            return ['disponible' => false];
        }

        [$equipo, $idCategoriaEdicion] = $participante;

        $proximo = $this->resolverPartido($equipo, $idEdicion, jugado: false);
        $ultimo = $this->resolverPartido($equipo, $idEdicion, jugado: true);
        $rivales = $this->resolverRivales($equipo, $proximo, $ultimo);

        $idGrupo = $proximo?->idGrupo ?? $ultimo?->idGrupo;
        if ($idGrupo === null) {
            $idGrupo = $equipo->grupos()->first()?->id;
        }

        $filas = $this->filasDelGrupo($idEdicion, $idGrupo);

        $payload = [
            'disponible' => true,
            'equipo' => [
                'nombre' => $equipo->nombre,
                'idCategoria' => $idCategoriaEdicion,
                'foto' => $equipo->foto,
            ],
            'proximo' => $proximo !== null ? $this->armarProximo($proximo, $equipo, $rivales) : null,
            'ultimo' => $ultimo !== null ? $this->armarUltimo($ultimo, $equipo, $rivales) : null,
            'posicion' => $this->armarPosicion($equipo, $filas),
            'forma' => $this->armarForma($equipo, $idEdicion),
            'links' => $this->armarLinks($equipo, $idEdicion, $idCategoriaEdicion, $idGrupo),
        ];

        if ($conDetalle) {
            $payload['detalle'] = [
                'ultimos' => $this->armarUltimos($equipo, $idEdicion),
                'tabla' => $this->armarTabla($equipo, $filas),
                'goleadores' => $this->armarGoleadores($idEdicion, $idCategoriaEdicion),
            ];
        }

        return $payload;
    }

    /**
     * Devuelve el equipo resuelto y su categoría de la edición pedida.
     *
     * @return array{0: Equipo, 1: int|null}|null
     */
    private function resolverParticipante(string $nombre, int $idEdicion, ?int $idCategoria): ?array
    {
        $inscripto = $this->equiposDeEdicion
            ->participantes($idEdicion)
            ->where('nombre', self::normalizarNombre($nombre))
            ->when(
                $idCategoria !== null,
                fn (Collection $inscriptos) => $inscriptos->where('idCategoria', $idCategoria)
            )
            ->sortBy('id')
            ->first();

        if ($inscripto === null) {
            return null;
        }

        $equipo = Equipo::find($inscripto['id']);

        return $equipo === null ? null : [$equipo, $inscripto['idCategoria']];
    }

    /**
     * Normaliza el nombre igual que el mutator Equipo::setNombreAttribute
     * (colapsar espacios + Title Case mbstring + siglas en mayúscula) para
     * que la resolución comparta la regla de persistencia. Vive acá porque
     * el modelo no es una superficie editable de este change.
     */
    public static function normalizarNombre(string $nombre): string
    {
        $nombre = trim((string) preg_replace('/\s+/', ' ', $nombre));

        $minusculas = mb_strtolower($nombre, 'UTF-8');
        $partes = preg_split('/(\s+)/u', $minusculas, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($partes as $i => $parte) {
            if (preg_match('/^\s+$/u', $parte)) {
                continue;
            }

            $partes[$i] = preg_replace_callback(
                '/\p{L}/u',
                fn ($coincidencia) => mb_strtoupper($coincidencia[0], 'UTF-8'),
                $parte,
                1
            );
        }
        $titulo = implode('', $partes);

        foreach (['CA', 'AF', 'FC', 'RC'] as $sigla) {
            $patron = '/(?<!\p{L})'.preg_quote(ucfirst(mb_strtolower($sigla, 'UTF-8')), '/').'(?!\p{L})/u';
            $titulo = preg_replace($patron, $sigla, $titulo);
        }

        return $titulo;
    }

    private function resolverPartido(Equipo $equipo, int $idEdicion, bool $jugado): ?Partido
    {
        return Partido::query()
            ->where('idEdicion', $idEdicion)
            ->where(fn ($query) => $query
                ->where('idEquipoLocal', $equipo->id)
                ->orWhere('idEquipoVisitante', $equipo->id))
            ->where(function ($query) use ($jugado) {
                if ($jugado) {
                    $query->where('jugado', 1);

                    return;
                }
                $query->where('jugado', 0)->orWhereNull('jugado');
            })
            ->whereNotNull('horario_datetime')
            ->when(! $jugado, fn ($query) => $query->where('horario_datetime', '>=', now()))
            ->orderBy('horario_datetime', $jugado ? 'desc' : 'asc')
            ->orderBy('idFechas', $jugado ? 'desc' : 'asc')
            ->with('fecha')
            ->first();
    }

    private function resolverRivales(Equipo $equipo, ?Partido $proximo, ?Partido $ultimo): Collection
    {
        $idsRivales = collect([$proximo, $ultimo])
            ->filter()
            ->map(fn (Partido $partido) => $this->idRival($partido, $equipo))
            ->unique()
            ->values();

        if ($idsRivales->isEmpty()) {
            return collect();
        }

        return Equipo::query()->whereIn('id', $idsRivales)->pluck('nombre', 'id');
    }

    private function armarProximo(Partido $partido, Equipo $equipo, Collection $rivales): array
    {
        return [
            'rival' => $rivales->get($this->idRival($partido, $equipo)),
            'esLocal' => $this->esLocal($partido, $equipo),
            'fecha_nombre' => $partido->fecha?->nombre,
            'horario' => Carbon::parse($partido->horario_datetime)
                ->locale(config('app.locale'))
                ->translatedFormat('D d/m · H:i'),
            'cancha' => $partido->cancha !== null ? 'Cancha '.$partido->cancha : null,
        ];
    }

    private function armarUltimo(Partido $partido, Equipo $equipo, Collection $rivales): array
    {
        $esLocal = $this->esLocal($partido, $equipo);

        return [
            'rival' => $rivales->get($this->idRival($partido, $equipo)),
            'esLocal' => $esLocal,
            'goles_favor' => (int) ($esLocal ? $partido->golesEquipoLocal : $partido->golesEquipoVisitante),
            'goles_contra' => (int) ($esLocal ? $partido->golesEquipoVisitante : $partido->golesEquipoLocal),
        ];
    }

    /**
     * Tabla del grupo con el mismo criterio de orden de la tabla pública de
     * posiciones (puntos, actividad, diferencia, goles a favor y nombre), para
     * que ambos lugares coincidan siempre.
     *
     * @return Collection<int, TablaPosicion>
     */
    private function filasDelGrupo(int $idEdicion, ?int $idGrupo): Collection
    {
        if ($idGrupo === null) {
            return collect();
        }

        return TablaPosicion::query()
            ->join('equipos', 'tabla_posiciones.idEquipo', '=', 'equipos.id')
            ->where('tabla_posiciones.idGrupo', $idGrupo)
            ->where(function ($query) use ($idEdicion) {
                $query->where('tabla_posiciones.idEdicion', $idEdicion)
                    ->orWhere('tabla_posiciones.idEdicion', 0);
            })
            ->whereExists(function ($query) use ($idEdicion) {
                $query->selectRaw('1')
                    ->from('equipo_ediciones')
                    ->whereColumn('equipo_ediciones.idEquipo', 'tabla_posiciones.idEquipo')
                    ->where('equipo_ediciones.idEdicion', $idEdicion);
            })
            ->orderBy('tabla_posiciones.puntos', 'DESC')
            ->orderByRaw('CASE WHEN tabla_posiciones.jugado > 0 THEN 1 ELSE 0 END DESC')
            ->orderBy('tabla_posiciones.diferenciaGoles', 'DESC')
            ->orderBy('tabla_posiciones.golesFavor', 'DESC')
            ->orderBy('equipos.nombre', 'ASC')
            ->get(['tabla_posiciones.*', 'equipos.nombre as nombreEquipo', 'equipos.foto as fotoEquipo']);
    }

    /** Ubicación del equipo dentro de su grupo. */
    private function armarPosicion(Equipo $equipo, Collection $filas): ?array
    {
        $fila = $filas->firstWhere('idEquipo', $equipo->id);
        if ($fila === null) {
            return null;
        }

        return [
            'posicion' => $filas->search(fn ($item) => (int) $item->idEquipo === (int) $equipo->id) + 1,
            'total' => $filas->count(),
            'puntos' => (int) $fila->puntos,
            'diferencia' => (int) $fila->diferenciaGoles,
        ];
    }

    /**
     * Resultado (G/E/P) de los últimos cinco partidos jugados, del más
     * reciente al más viejo.
     *
     * @return list<string>
     */
    private function armarForma(Equipo $equipo, int $idEdicion): array
    {
        return Partido::query()
            ->where('idEdicion', $idEdicion)
            ->where(fn ($query) => $query
                ->where('idEquipoLocal', $equipo->id)
                ->orWhere('idEquipoVisitante', $equipo->id))
            ->where('jugado', 1)
            ->whereNotNull('horario_datetime')
            ->orderBy('horario_datetime', 'desc')
            ->orderBy('idFechas', 'desc')
            ->limit(5)
            ->get()
            ->map(function (Partido $partido) use ($equipo) {
                $favor = (int) ($this->esLocal($partido, $equipo) ? $partido->golesEquipoLocal : $partido->golesEquipoVisitante);
                $contra = (int) ($this->esLocal($partido, $equipo) ? $partido->golesEquipoVisitante : $partido->golesEquipoLocal);

                return match (true) {
                    $favor > $contra => 'G',
                    $favor === $contra => 'E',
                    default => 'P',
                };
            })
            ->values()
            ->all();
    }

    /**
     * Últimos cinco partidos jugados, del más reciente al más viejo, con las
     * instancias finales incluidas.
     *
     * @return list<array<string, mixed>>
     */
    private function armarUltimos(Equipo $equipo, int $idEdicion): array
    {
        $jugados = fn (string $modelo, string $horario) => $modelo::query()
            ->where('idEdicion', $idEdicion)
            ->where(fn ($query) => $query
                ->where('idEquipoLocal', $equipo->id)
                ->orWhere('idEquipoVisitante', $equipo->id))
            ->whereNotNull(['golesEquipoLocal', 'golesEquipoVisitante', $horario])
            ->orderByDesc($horario)
            ->limit(5)
            ->with(['equipoLocal:id,nombre,foto', 'equipoVisitante:id,nombre,foto']);

        $regulares = $jugados(Partido::class, 'horario_datetime')->where('jugado', 1)->with('fecha')->get()
            ->map(fn (Partido $partido) => [$partido, $partido->horario_datetime, 'partido', $partido->fecha?->nombre]);
        $finales = $jugados(InstanciaFinal::class, 'horario')->with(['fase', 'copa'])->get()
            ->map(fn (InstanciaFinal $final) => [$final, $final->horario, 'instancia_final', $final->copa?->nombre ?? $final->fase?->nombre]);

        return $regulares->concat($finales)
            ->sortByDesc(fn (array $fila) => Carbon::parse($fila[1])->timestamp)
            ->take(5)
            ->map(fn (array $fila) => $this->armarResultado($equipo, ...$fila))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function armarResultado(Equipo $equipo, Partido|InstanciaFinal $partido, mixed $horario, string $tipo, ?string $instancia): array
    {
        $signo = $partido->golesEquipoLocal <=> $partido->golesEquipoVisitante;
        $conPenales = $signo === 0 && isset($partido->penalesEquipoLocal, $partido->penalesEquipoVisitante);
        if ($conPenales) {
            $signo = $partido->penalesEquipoLocal <=> $partido->penalesEquipoVisitante;
        }
        if ((int) $partido->idEquipoLocal !== $equipo->id) {
            $signo = -$signo;
        }

        return [
            'local' => $partido->equipoLocal?->nombre,
            'foto_local' => $partido->equipoLocal?->foto,
            'visitante' => $partido->equipoVisitante?->nombre,
            'foto_visitante' => $partido->equipoVisitante?->foto,
            'goles_local' => (int) $partido->golesEquipoLocal,
            'goles_visitante' => (int) $partido->golesEquipoVisitante,
            'penales' => $conPenales ? $partido->penalesEquipoLocal.' - '.$partido->penalesEquipoVisitante : null,
            'resultado' => ['P', 'E', 'G'][$signo + 1],
            'dia' => Carbon::parse($horario)->format('d/m'),
            'instancia' => $instancia,
            'planilla' => filled($partido->public_token)
                ? route('planillas-publicas.show', ['tipoPartido' => $tipo, 'publicToken' => $partido->public_token])
                : null,
        ];
    }

    /**
     * Primeros cuatro puestos; si el equipo está más abajo ocupa el último lugar.
     *
     * @return list<array<string, mixed>>
     */
    private function armarTabla(Equipo $equipo, Collection $filas): array
    {
        $puestos = $filas->values()->map(fn (TablaPosicion $fila, int $indice) => [
            'posicion' => $indice + 1,
            'equipo' => $fila->nombreEquipo,
            'foto' => $fila->fotoEquipo,
            'puntos' => (int) $fila->puntos,
            'jugados' => (int) $fila->jugado,
            'diferencia' => (int) $fila->diferenciaGoles,
            'propio' => (int) $fila->idEquipo === (int) $equipo->id,
        ]);
        $primeros = $puestos->take(4);
        $propio = $puestos->firstWhere('propio', true);

        return $propio === null || $propio['posicion'] <= 4
            ? $primeros->all()
            : $primeros->take(3)->push($propio)->all();
    }

    /** @return list<array<string, mixed>> */
    private function armarGoleadores(int $idEdicion, ?int $idCategoria): array
    {
        return TablaGoleador::query()
            ->join('equipos', 'tabla_goleadores.idEquipo', '=', 'equipos.id')
            ->join('jugadores', 'tabla_goleadores.dni_jugador', '=', 'jugadores.dni')
            ->where('tabla_goleadores.idEdicion', $idEdicion)
            ->when($idCategoria !== null, fn ($query) => $query->where('tabla_goleadores.idCategoria', $idCategoria))
            ->orderByDesc('tabla_goleadores.cantidadGoles')
            ->orderBy('jugadores.apellido')
            ->limit(3)
            ->get(['jugadores.apellido', 'jugadores.nombre', 'equipos.nombre as nombreEquipo', 'equipos.foto', 'tabla_goleadores.cantidadGoles'])
            ->map(fn (TablaGoleador $fila) => [
                'jugador' => $fila->apellido.' '.$fila->nombre,
                'equipo' => $fila->nombreEquipo,
                'foto' => $fila->foto,
                'goles' => (int) $fila->cantidadGoles,
            ])
            ->all();
    }

    private function armarLinks(Equipo $equipo, int $idEdicion, ?int $idCategoria, ?int $idGrupo): array
    {
        return [
            'fixture' => route('fixture', ['idEdicion' => $idEdicion, 'equipo' => $equipo->nombre]),
            'tabla' => route('tabla-posiciones', array_filter([
                'idEdicion' => $idEdicion,
                'idCategoria' => $idCategoria,
                'idGrupo' => $idGrupo,
            ])),
        ];
    }

    private function esLocal(Partido $partido, Equipo $equipo): bool
    {
        return (int) $partido->idEquipoLocal === $equipo->id;
    }

    private function idRival(Partido $partido, Equipo $equipo): int
    {
        return $this->esLocal($partido, $equipo)
            ? (int) $partido->idEquipoVisitante
            : (int) $partido->idEquipoLocal;
    }
}

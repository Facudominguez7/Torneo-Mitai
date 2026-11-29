<?php

namespace App\Services\Panel;

use App\Models\InstanciaFinal;
use App\Models\Partido;
use Illuminate\Database\Query\Builder as ConsultaBase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Asistencia de una edición (#202, consulta separada).
 *
 * La consulta de asistencia queda separada del listado de deportes: la
 * cohorte de asistentes sale de los partidos efectivamente disputados
 * (`jugado = 1` y sin adjudicación por «No vino»; las instancias finales
 * con los dos resultados cargados) dentro de las últimas jornadas pedidas.
 *
 * El total y el roster usan la MISMA cohorte: la búsqueda del roster solo
 * filtra lo mostrado, nunca el total, y el conteo por persona es de días
 * calendario distintos (dos partidos el mismo día son una sola asistencia
 * de jornada).
 */
final class AsistenciaRecienteEdicionService
{
    public const JORNADAS_PREDETERMINADAS = 5;

    public const JORNADAS_MAXIMAS = 365;

    /** @return array{jornadas: int, jugadores: int} */
    public function contar(int $idEdicion, int $limite): array
    {
        $disputados = $this->unionDisputados($idEdicion);
        $jornadas = $this->jornadasEnAlcance($disputados, $limite);

        return ['jornadas' => $jornadas->count(), 'jugadores' => $this->contarJugadores($idEdicion, $disputados, $jornadas)];
    }

    /**
     * Cifras y detalle de la asistencia para la consulta separada.
     *
     * `fechas` son los días calendario reales incluidos en el alcance
     * (desduplicados, del más reciente para atrás); `roster` es una fila por
     * jugador asistente con sus jornadas distintas, de mayor a menor, con
     * búsqueda opcional por nombre, apellido o DNI. La búsqueda es siempre
     * para mostrar: el total de `jugadores` no depende de ella.
     *
     * @return array{jornadas: int, jugadores: int, fechas: list<string>, roster: Collection<int, object>}
     */
    public function consultar(int $idEdicion, int $limite, ?string $busquedaRoster = null): array
    {
        $disputados = $this->unionDisputados($idEdicion);
        $jornadas = $this->jornadasEnAlcance($disputados, $limite);

        return [
            'jornadas' => $jornadas->count(),
            'jugadores' => $this->contarJugadores($idEdicion, $disputados, $jornadas),
            'fechas' => $jornadas->all(),
            'roster' => $this->consultarRoster($idEdicion, $disputados, $jornadas, $busquedaRoster),
        ];
    }

    /**
     * Partidos disputados de la edición (normales + finales) como unión
     * polimórfica con el día calendario de cada uno.
     */
    private function unionDisputados(int $idEdicion): ConsultaBase
    {
        $ahora = now();
        $partidos = Partido::query()
            ->selectRaw('id, ? as tipo, DATE(horario_datetime) as jornada', [Partido::class])
            ->where('idEdicion', $idEdicion)
            ->where('jugado', true)
            ->whereNull('ganador_por_no_vino')
            ->where('horario_datetime', '<=', $ahora)
            ->toBase();

        $finales = InstanciaFinal::query()
            ->selectRaw('id, ? as tipo, DATE(horario) as jornada', [InstanciaFinal::class])
            ->where('idEdicion', $idEdicion)
            ->whereNotNull('golesEquipoLocal')
            ->whereNotNull('golesEquipoVisitante')
            ->where('horario', '<=', $ahora)
            ->toBase();

        return $partidos->unionAll($finales);
    }

    /**
     * Las últimas jornadas jugadas distinctas, del día más reciente para
     * atrás: es el alcance real del conteo y el que recibe el panel.
     *
     * @return Collection<int, string>
     */
    private function jornadasEnAlcance(ConsultaBase $disputados, int $limite): Collection
    {
        return DB::query()->fromSub($disputados, 'disputados')
            ->distinct()->orderByDesc('jornada')->limit($limite)->pluck('jornada');
    }

    /**
     * Total de asistentes distintos dentro del alcance: la misma cohorte
     * que alimenta el roster, pero sin ningún filtro de búsqueda.
     *
     * @param  Collection<int, mixed>  $jornadas
     */
    private function contarJugadores(int $idEdicion, ConsultaBase $disputados, Collection $jornadas): int
    {
        return DB::query()->fromSub($disputados, 'disputados')
            ->join('planilla_jugadores', function ($join): void {
                $join->on('planilla_jugadores.partido_id', '=', 'disputados.id')
                    ->on('planilla_jugadores.partido_type', '=', 'disputados.tipo');
            })
            ->whereIn('disputados.jornada', $jornadas)
            ->where('planilla_jugadores.idEdicion', $idEdicion)
            ->where('planilla_jugadores.asistio', true)
            ->distinct()->count('planilla_jugadores.dni_jugador');
    }

    /**
     * Roster nominal dentro del alcance: una fila por dni con la cantidad
     * de jornadas distintas a las que asistió. Incluye jugadores históricos
     * (que ya no están activos en la lista de buena fe): la asistencia lee
     * las líneas de planilla, no el listado de deportes.
     *
     * @param  Collection<int, mixed>  $jornadas
     * @return Collection<int, object>
     */
    private function consultarRoster(int $idEdicion, ConsultaBase $disputados, Collection $jornadas, ?string $busqueda): Collection
    {
        $filas = DB::query()->fromSub($disputados, 'disputados')
            ->join('planilla_jugadores', function ($join): void {
                $join->on('planilla_jugadores.partido_id', '=', 'disputados.id')
                    ->on('planilla_jugadores.partido_type', '=', 'disputados.tipo');
            })
            ->leftJoin('jugadores', 'jugadores.dni', '=', 'planilla_jugadores.dni_jugador')
            ->whereIn('disputados.jornada', $jornadas)
            ->where('planilla_jugadores.idEdicion', $idEdicion)
            ->where('planilla_jugadores.asistio', true)
            ->groupBy('planilla_jugadores.dni_jugador', 'jugadores.apellido', 'jugadores.nombre')
            ->select('planilla_jugadores.dni_jugador', 'jugadores.nombre', 'jugadores.apellido')
            ->selectRaw('COUNT(DISTINCT disputados.jornada) as asistencias')
            ->orderByDesc('asistencias')
            ->orderByRaw("COALESCE(jugadores.apellido, 'zzz'), COALESCE(jugadores.nombre, 'zzz')")
            ->orderBy('planilla_jugadores.dni_jugador')
            ->get();

        if (filled($busqueda)) {
            $termino = mb_strtolower(trim($busqueda));
            $filas = $filas->filter(function ($fila) use ($termino): bool {
                $textoNombre = mb_strtolower(($fila->apellido ?? '').' '.($fila->nombre ?? ''));
                $dni = mb_strtolower((string) $fila->dni_jugador);

                return str_contains($textoNombre, $termino) || str_contains($dni, $termino);
            })->values();
        }

        return $filas->map(fn ($fila) => (object) [
            'dni' => (string) $fila->dni_jugador,
            'nombre' => $fila->nombre,
            'apellido' => $fila->apellido,
            'asistencias' => (int) $fila->asistencias,
        ]);
    }
}

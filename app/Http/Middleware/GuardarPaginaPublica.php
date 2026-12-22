<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Symfony\Component\HttpFoundation\Response as RespuestaBase;

/**
 * Guarda las páginas públicas ya armadas para quien no inició sesión, así casi
 * todas las visitas se atienden sin abrir una conexión a la base (el hosting las
 * rechaza cuando llegan varias juntas).
 */
class GuardarPaginaPublica
{
    /** Después del minuto la copia queda como respaldo por si la base no responde. */
    private const RESPALDO_SEGUNDOS = 86400;

    /** Páginas distintas que se suman por hora: evita que alguien llene el disco inventando parámetros. */
    private const NUEVAS_POR_HORA = 500;

    private const MARCA_TOKEN = '%%token-del-visitante%%';

    /** Parámetros de los filtros del sitio; con cualquier otro la página no se guarda. */
    private const PARAMETROS = ['idEdicion', 'idCategoria', 'idGrupo', 'idFecha', 'categoria', 'estado', 'copa', 'fase', 'sort', 'dir', 'page', 'detalle'];

    public function handle(Request $request, Closure $next): RespuestaBase
    {
        if (! $this->esGuardable($request)) {
            return $next($request);
        }

        $paginas = Cache::store('paginas');
        $clave = self::clave($request);
        $guardada = $paginas->get($clave);

        if ($guardada !== null && now()->getTimestamp() - $guardada['hora'] < config('cache.paginas_segundos')) {
            return $this->mostrar($request, $guardada, 'guardada');
        }

        // Al vencer, una sola visita rearma la página; las demás ven la anterior.
        $turno = $paginas->lock($clave.':armando', 30);
        $esMiTurno = $turno->get();
        if (! $esMiTurno && $guardada !== null) {
            return $this->mostrar($request, $guardada, 'vencida');
        }

        // Todavía no hay nada guardado y otra visita la está armando: conviene esperarla antes que competir por la base.
        for ($espera = 0; ! $esMiTurno && $espera < 15; $espera++) {
            Sleep::for(100)->milliseconds();
            $guardada = $paginas->get($clave);
            if ($guardada !== null) {
                return $this->mostrar($request, $guardada, 'guardada');
            }
        }

        try {
            $respuesta = $next($request);
        } finally {
            if ($esMiTurno) {
                $turno->release();
            }
        }

        if ($guardada !== null && $respuesta->isServerError()) {
            return $this->mostrar($request, $guardada, 'vencida');
        }

        $this->guardar($paginas, $clave, $request, $respuesta);

        return $respuesta;
    }

    public static function clave(Request $request): string
    {
        $parametros = array_filter($request->query(), fn (mixed $valor): bool => $valor !== null && $valor !== '');
        ksort($parametros);

        return sha1($request->getSchemeAndHttpHost().$request->getPathInfo().'?'.http_build_query($parametros));
    }

    private function esGuardable(Request $request): bool
    {
        if (config('cache.paginas_segundos') <= 0 || ! $request->isMethod('GET') || $request->ajax()) {
            return false;
        }

        foreach ($request->query() as $nombre => $valor) {
            if (is_array($valor)) {
                return false;
            }
            // El nombre del equipo es texto libre; el resto son números o claves cortas.
            $valido = $nombre === 'nombre'
                ? mb_strlen((string) $valor) <= 100
                : in_array($nombre, self::PARAMETROS, true) && preg_match('/^[\w-]{0,30}$/', (string) $valor) === 1;
            if (! $valido) {
                return false;
            }
        }

        // Avisos y errores de formulario son de una sola persona.
        return $request->session()->get('_flash.old', []) === [] && $request->user() === null;
    }

    private function guardar(Repository $paginas, string $clave, Request $request, RespuestaBase $respuesta): void
    {
        if (! ($respuesta instanceof Response || $respuesta instanceof JsonResponse) || $respuesta->getStatusCode() !== 200) {
            return;
        }

        if (! $paginas->has($clave) && ! $this->hayLugar($paginas)) {
            return;
        }

        $paginas->put($clave, [
            'html' => str_replace($request->session()->token(), self::MARCA_TOKEN, (string) $respuesta->getContent()),
            'tipo' => $respuesta->headers->get('Content-Type', 'text/html; charset=UTF-8'),
            'hora' => now()->getTimestamp(),
        ], self::RESPALDO_SEGUNDOS);
    }

    private function hayLugar(Repository $paginas): bool
    {
        $contador = 'nuevas:'.now()->format('YmdH');
        $paginas->add($contador, 0, 3600);

        return $paginas->increment($contador) <= self::NUEVAS_POR_HORA;
    }

    /** @param array{html: string, tipo: string, hora: int} $guardada */
    private function mostrar(Request $request, array $guardada, string $estado): Response
    {
        return new Response(
            str_replace(self::MARCA_TOKEN, $request->session()->token(), $guardada['html']),
            200,
            ['Content-Type' => $guardada['tipo'], 'X-Pagina' => $estado],
        );
    }
}

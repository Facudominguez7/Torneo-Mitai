<?php

namespace App\Http\Middleware;

use App\Models\Edicion;
use App\Services\TemaEdicionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica el tema visual de la edición que se está mirando (S2).
 *
 * Prepend la carpeta `resources/views/temas/{tema}` al finder de vistas, así
 * cualquier vista (páginas, layouts, partials y componentes anónimos) se busca
 * primero en el tema y cae a la vista normal si el tema no la redefine.
 * El panel queda siempre fuera: mantiene el diseño de Mitai.
 */
class AplicarTemaEdicion
{
    public function __construct(private readonly TemaEdicionService $temas) {}

    public function handle(Request $request, Closure $next): Response
    {
        // El panel nunca se tematiza; se comparte null para que el head no
        // arrastre el CSS del tema de una request anterior del mismo proceso.
        $tema = $request->is('Panel', 'Panel/*')
            ? null
            : $this->temas->temaDe($this->edicionMostrada($request));

        $this->aplicarRutasDeVistas($tema);

        View::share('temaActual', $tema);
        $request->attributes->set('temaActual', $tema);

        return $next($request);
    }

    /**
     * Edición que muestran las páginas públicas: `idEdicion` de la URL si es
     * numérica y existe; si no, la última edición.
     */
    private function edicionMostrada(Request $request): ?Edicion
    {
        $idEdicion = $request->query('idEdicion', $request->route('idEdicion'));

        if (is_scalar($idEdicion) && is_numeric($idEdicion)) {
            $edicion = Edicion::query()->find((int) $idEdicion);

            if ($edicion !== null) {
                return $edicion;
            }
        }

        return Edicion::query()->orderByDesc('id')->first();
    }

    /**
     * Deja la carpeta del tema primero en el orden de búsqueda de vistas.
     */
    private function aplicarRutasDeVistas(?string $tema): void
    {
        $finder = View::getFinder();

        if (! $finder instanceof FileViewFinder) {
            if ($tema !== null) {
                $finder->prependLocation(rtrim((string) config('temas.ruta_vistas'), '/').'/'.$tema);
            }

            return;
        }

        if ($tema !== null) {
            $rutaTema = rtrim((string) config('temas.ruta_vistas'), '/').'/'.$tema;

            if (! in_array($rutaTema, $finder->getPaths(), true)) {
                $finder->prependLocation($rutaTema);
                $finder->flush();
            }

            return;
        }

        // Sin tema se vuelve al orden base: el finder es un singleton del
        // proceso y un tema prependido antes no debe filtrarse al panel ni a
        // la siguiente request (tests del mismo proceso, Octane).
        $rutasBase = array_values(config('view.paths', [resource_path('views')]));

        if ($rutasBase !== [] && ($finder->getPaths()[0] ?? null) !== $rutasBase[0]) {
            $finder->setPaths($rutasBase);
            $finder->flush();
        }
    }
}

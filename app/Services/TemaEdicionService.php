<?php

namespace App\Services;

use App\Models\Edicion;
use Illuminate\Support\Facades\File;

/**
 * Resuelve el tema visual de una edición (S2 del pedido "temas por edición").
 *
 * El tema es un slug guardado en `ediciones.tema`. Solo es válido si respeta
 * el formato de slug y si existe la carpeta de vistas del tema; cualquier otro
 * valor (nulo, viejo, con barras para salir de la carpeta) vuelve al diseño
 * actual de Mitai.
 */
class TemaEdicionService
{
    /**
     * Slug en minúsculas, números y guiones simples entre segmentos.
     * Evita separadores de ruta y nombres que no son temas reales.
     */
    private const PATRON_SLUG = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /** @var array<int, string>|null */
    private ?array $temasDisponibles = null;

    /**
     * Carpetas de `config('temas.ruta_vistas')` cuyo nombre es un slug válido.
     *
     * @return array<int, string>
     */
    public function temasDisponibles(): array
    {
        if ($this->temasDisponibles !== null) {
            return $this->temasDisponibles;
        }

        $ruta = (string) config('temas.ruta_vistas');

        if ($ruta === '' || ! is_dir($ruta)) {
            return $this->temasDisponibles = [];
        }

        $temas = [];

        foreach (File::directories($ruta) as $directorio) {
            $nombre = basename($directorio);

            if (preg_match(self::PATRON_SLUG, $nombre) === 1) {
                $temas[] = $nombre;
            }
        }

        sort($temas);

        return $this->temasDisponibles = $temas;
    }

    /**
     * Tema efectivo de la edición: null cuando no hay tema o cuando el slug
     * guardado ya no corresponde a ninguna carpeta de temas.
     */
    public function temaDe(?Edicion $edicion): ?string
    {
        $tema = $edicion?->tema;

        if (! is_string($tema) || preg_match(self::PATRON_SLUG, $tema) !== 1) {
            return null;
        }

        return in_array($tema, $this->temasDisponibles(), true) ? $tema : null;
    }

    /**
     * Entrada CSS (tal como la espera Vite) del tema, solo si el archivo existe.
     */
    public function cssDe(?string $tema): ?string
    {
        if ($tema === null || preg_match(self::PATRON_SLUG, $tema) !== 1) {
            return null;
        }

        $entrada = trim((string) config('temas.ruta_css'), '/').'/'.$tema.'.css';

        return is_file(base_path($entrada)) ? $entrada : null;
    }

    /**
     * Entrada JS del tema (tal como la espera Vite), solo si el archivo existe.
     * La carpeta puede venir relativa a la raíz del proyecto o absoluta.
     */
    public function jsDe(?string $tema): ?string
    {
        if ($tema === null || preg_match(self::PATRON_SLUG, $tema) !== 1) {
            return null;
        }

        $carpeta = rtrim((string) config('temas.ruta_js'), '/');

        if ($carpeta === '') {
            return null;
        }

        $entrada = $carpeta.'/'.$tema.'.js';
        $ruta = str_starts_with($carpeta, '/') ? $entrada : base_path($entrada);

        return is_file($ruta) ? $entrada : null;
    }
}

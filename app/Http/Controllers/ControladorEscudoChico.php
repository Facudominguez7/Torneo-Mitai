<?php

namespace App\Http\Controllers;

use App\Services\EscudoChicoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ControladorEscudoChico extends Controller
{
    /** Solo se llega acá la primera vez: después el archivo existe y lo entrega el servidor web. */
    public function show(string $foto, EscudoChicoService $escudos): BinaryFileResponse|RedirectResponse
    {
        abort_unless(is_file(public_path("fotos/equipos/{$foto}")), 404);

        try {
            $chico = $escudos->crear($foto);
        } catch (Throwable $e) {
            Log::warning('No se pudo achicar el escudo.', ['foto' => $foto, 'error' => $e->getMessage()]);
            $chico = null;
        }

        return $chico === null
            ? redirect()->to(asset("fotos/equipos/{$foto}"))
            : response()->file($chico, ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}

<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\File;

/**
 * Achica los escudos para las listas del sitio público: los originales llegan a
 * pesar 2 MB y se ven a 32 px. Se guarda en fotos/equipos/chicos, así desde el
 * segundo pedido responde el servidor web sin pasar por Laravel.
 */
class EscudoChicoService
{
    /** Alcanza para el tamaño mayor en pantalla (72 px) en teléfonos de doble densidad. */
    private const LADO = 144;

    /** Tope de la imagen a abrir: evita agotar la memoria con un archivo desmedido. */
    private const PIXELES_MAXIMOS = 25_000_000;

    /**
     * @return string|null Ruta del archivo creado, o null si no se puede achicar.
     */
    public function crear(string $foto): ?string
    {
        $origen = public_path("fotos/equipos/{$foto}");
        $imagen = $this->abrir($origen);
        if ($imagen === null) {
            return null;
        }

        $escala = min(1, self::LADO / max(imagesx($imagen), imagesy($imagen)));
        $ancho = max(1, (int) round(imagesx($imagen) * $escala));
        $alto = max(1, (int) round(imagesy($imagen) * $escala));

        $chica = imagecreatetruecolor($ancho, $alto);
        imagealphablending($chica, false);
        imagesavealpha($chica, true);
        imagecopyresampled($chica, $imagen, 0, 0, 0, 0, $ancho, $alto, imagesx($imagen), imagesy($imagen));

        $destino = public_path("fotos/equipos/chicos/{$foto}.webp");
        File::ensureDirectoryExists(dirname($destino));

        // Se escribe aparte y se renombra: dos pedidos a la vez nunca ven un archivo a medias.
        $temporal = $destino.'.'.uniqid('', true);
        if (! imagewebp($chica, $temporal, 82)) {
            File::delete($temporal);

            return null;
        }
        rename($temporal, $destino);

        return $destino;
    }

    private function abrir(string $ruta): ?GdImage
    {
        $datos = @getimagesize($ruta);
        if (! function_exists('imagewebp') || $datos === false || $datos[0] * $datos[1] > self::PIXELES_MAXIMOS) {
            return null;
        }

        $imagen = @imagecreatefromstring(File::get($ruta));

        return $imagen === false ? null : $imagen;
    }
}

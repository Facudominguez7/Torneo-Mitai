<?php

// Versión chica de los escudos: se crea la primera vez que alguien la pide y
// después la sirve el servidor web como un archivo más. El original no cambia.

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->publico = sys_get_temp_dir().'/escudos-'.uniqid();
    File::makeDirectory($this->publico.'/fotos/equipos', 0755, true);
    $this->app->usePublicPath($this->publico);
});

afterEach(fn () => File::deleteDirectory($this->publico));

function guardarEscudo(string $ruta, string $formato, int $ancho, int $alto): void
{
    $imagen = imagecreatetruecolor($ancho, $alto);
    imagesavealpha($imagen, true);
    imagefill($imagen, 0, 0, imagecolorallocatealpha($imagen, 0, 0, 0, 127));
    imagefilledrectangle($imagen, 0, 0, intdiv($ancho, 2), $alto, imagecolorallocate($imagen, 200, 30, 30));
    match ($formato) {
        'png' => imagepng($imagen, $ruta),
        'jpg' => imagejpeg($imagen, $ruta),
        'webp' => imagewebp($imagen, $ruta),
    };
}

it('crea una versión chica en webp sin tocar el original', function (string $formato) {
    $original = "{$this->publico}/fotos/equipos/escudo.{$formato}";
    guardarEscudo($original, $formato, 1200, 600);
    $huella = md5_file($original);

    $this->get("/fotos/equipos/chicos/escudo.{$formato}.webp")
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeaderMissing('Set-Cookie');

    $chico = "{$this->publico}/fotos/equipos/chicos/escudo.{$formato}.webp";
    expect(getimagesize($chico))->toMatchArray([0 => 144, 1 => 72, 'mime' => 'image/webp'])
        ->and(md5_file($original))->toBe($huella)
        ->and(File::files(dirname($chico)))->toHaveCount(1);

    if ($formato !== 'jpg') {
        $borde = imagecolorsforindex($imagen = imagecreatefromwebp($chico), imagecolorat($imagen, 140, 36));
        expect($borde['alpha'])->toBeGreaterThan(100);
    }
})->with(['png', 'jpg', 'webp'])->skip(! function_exists('imagewebp'), 'PHP sin soporte WebP');

it('no agranda un escudo que ya es chico', function () {
    guardarEscudo("{$this->publico}/fotos/equipos/chico.png", 'png', 60, 50);

    $this->get('/fotos/equipos/chicos/chico.png.webp')->assertOk();

    expect(getimagesize("{$this->publico}/fotos/equipos/chicos/chico.png.webp"))->toMatchArray([0 => 60, 1 => 50]);
})->skip(! function_exists('imagewebp'), 'PHP sin soporte WebP');

it('lleva al original cuando no puede achicarlo', function () {
    File::put("{$this->publico}/fotos/equipos/roto.png", 'esto no es una imagen');

    $this->get('/fotos/equipos/chicos/roto.png.webp')->assertRedirect(asset('fotos/equipos/roto.png'));

    expect(File::exists("{$this->publico}/fotos/equipos/chicos/roto.png.webp"))->toBeFalse();
});

it('responde 404 si el escudo no existe o el nombre sale de la carpeta', function (string $nombre) {
    File::put("{$this->publico}/secreto.png", 'privado');

    $this->get("/fotos/equipos/chicos/{$nombre}.webp")->assertNotFound();
})->with(['no-existe.png', '..%2F..%2Fsecreto.png', '..']);

it('las páginas públicas piden la versión chica', function () {
    $html = Blade::render('<x-ce.escudo foto="1786843158.webp" />');

    expect($html)->toContain('fotos/equipos/chicos/1786843158.webp.webp');
});

<?php

// El nombre del archivo lo elige quien lo sube: la extensión guardada sale del contenido.

use App\Models\Categoria;
use App\Models\Edicion;
use App\Models\Equipo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->sitio = sys_get_temp_dir().'/escudo-extension-'.uniqid();
    File::makeDirectory($this->sitio.'/public_html/fotos/equipos', 0755, true);
    File::makeDirectory($this->sitio.'/public');
    $this->app->usePublicPath($this->sitio.'/public');
});

afterEach(fn () => File::deleteDirectory($this->sitio));

it('guarda el escudo con la extensión de su contenido, no la del nombre', function () {
    $admin = User::factory()->create(['rol' => 'admin', 'email_verified_at' => now()]);
    $edicion = Edicion::create(['nombre' => 'Edicion Escudo']);
    $categoria = Categoria::create(['idEdicion' => $edicion->id, 'nombreCategoria' => 'Sub 12']);
    $enviar = function (string $metodo, string $url) use ($admin, $edicion, $categoria): Equipo {
        $imagen = UploadedFile::fake()->image('escudo.png', 20, 20);
        $this->actingAs($admin)
            ->withSession(['_token' => 'token-escudo'])
            ->withHeaders(['X-CSRF-TOKEN' => 'token-escudo'])
            ->{$metodo}($url, [
                'nombre' => 'Escudo Fútbol Club',
                'idEdicion' => $edicion->id,
                'idCategoria' => $categoria->id,
                'foto' => new UploadedFile($imagen->getPathname(), 'escudo.html', 'image/png', null, true),
            ])
            ->assertSessionHasNoErrors()->assertRedirect();

        return Equipo::query()->sole();
    };

    $equipo = $enviar('post', route('equipo.store'));
    expect($equipo->foto)->toEndWith('.png')
        ->and(File::exists($this->sitio.'/public_html/fotos/equipos/'.$equipo->foto))->toBeTrue();

    expect($enviar('put', route('equipo.update', $equipo))->foto)->toEndWith('.png');
});

<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UsuarioGoogle;

function ingresarConGoogle(?string $id, string $email): void
{
    $usuario = (new UsuarioGoogle)->map(['id' => $id, 'name' => 'Socio Google', 'email' => $email, 'avatar' => 'https://example.org/avatar.png']);
    // Sin stateless(): Socialite tiene que comprobar que el ingreso empezó en este mismo navegador.
    Socialite::shouldReceive('driver->user')->andReturn($usuario);
}

it('no entra a la cuenta de otra persona aunque coincida el email', function (): void {
    User::factory()->create(['email' => 'compartido@gmail.com', 'google_id' => 'google-duenio']);
    ingresarConGoogle('google-otro', 'compartido@gmail.com');

    $this->get('/auth/google/callback')->assertRedirect('login')->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::query()->count())->toBe(1);
});

it('reconoce la cuenta de Google aunque su dueño haya cambiado el email del perfil', function (): void {
    $usuario = User::factory()->create(['email' => 'nuevo@gmail.com', 'google_id' => 'google-duenio']);
    ingresarConGoogle('google-duenio', 'anterior@gmail.com');

    $this->get('/auth/google/callback')->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($usuario);
    expect(User::query()->count())->toBe(1)
        ->and($usuario->fresh()->email)->toBe('nuevo@gmail.com');
});

it('no vincula Google a una cuenta creada con contraseña', function (): void {
    User::factory()->create(['email' => 'clave@gmail.com', 'google_id' => null]);
    ingresarConGoogle('google-otro', 'clave@gmail.com');

    $this->get('/auth/google/callback')->assertRedirect('login')->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('una respuesta de Google sin identificador no entra a ninguna cuenta', function (): void {
    User::factory()->create(['email' => 'clave@gmail.com', 'google_id' => null]);
    ingresarConGoogle(null, 'clave@gmail.com');

    $this->get('/auth/google/callback')->assertRedirect('login');

    $this->assertGuest();
});

it('empieza el ingreso en el mismo dominio al que vuelve Google', function (): void {
    config(['services.google' => ['client_id' => 'x', 'client_secret' => 'x', 'redirect' => 'https://torneo.test/auth/google/callback']]);

    // La sesión no se comparte entre "www" y el dominio solo.
    $this->get('https://www.torneo.test/auth/redirect')->assertRedirect('https://torneo.test/auth/redirect');

    $destino = $this->get('https://torneo.test/auth/redirect')->assertRedirect()->headers->get('Location');
    expect($destino)->toStartWith('https://accounts.google.com/')->toContain('state='.session('state'));
});

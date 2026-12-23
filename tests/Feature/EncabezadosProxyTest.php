<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->get('/prueba-proxy', fn (Request $request) => response()->json([
        'enlace' => url('/fixture'),
        'ip' => $request->ip(),
    ]));
});

it('un visitante no puede alterar los enlaces del sitio con X-Forwarded-Prefix', function () {
    $enlace = url('/fixture');

    $this->withHeaders(['X-Forwarded-Prefix' => '/enlace-falso'])
        ->getJson('/prueba-proxy')
        ->assertOk()
        ->assertJsonPath('enlace', $enlace);
});

it('sigue reconociendo https, el dominio y la IP que informa el proxy', function () {
    $this->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'torneo.test',
        'X-Forwarded-Port' => '443',
        'X-Forwarded-For' => '203.0.113.7',
    ])
        ->getJson('/prueba-proxy')
        ->assertOk()
        ->assertExactJson(['enlace' => 'https://torneo.test/fixture', 'ip' => '203.0.113.7']);
});

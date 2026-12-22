<?php

use App\Database\ConectorMysqlConReintento;

function conectorQueFalla(int $veces, string $mensaje): object
{
    return new class($veces, $mensaje) extends ConectorMysqlConReintento
    {
        public int $intentos = 0;

        public function __construct(private int $veces, private string $mensaje) {}

        protected function createPdoConnection($dsn, $username, #[SensitiveParameter] $password, $options)
        {
            if (++$this->intentos <= $this->veces) {
                throw new PDOException($this->mensaje);
            }

            return new PDO('sqlite::memory:');
        }
    };
}

it('reintenta la conexión que rechaza el hosting', function () {
    $conector = conectorQueFalla(2, 'SQLSTATE[HY000] [2002] Operation not permitted');

    expect($conector->createConnection('', [], []))->toBeInstanceOf(PDO::class)
        ->and($conector->intentos)->toBe(3);
});

it('informa el error si el rechazo sigue', function () {
    $conector = conectorQueFalla(99, 'SQLSTATE[HY000] [2002] Operation not permitted');

    expect(fn () => $conector->createConnection('', [], []))->toThrow(PDOException::class, 'Operation not permitted')
        ->and($conector->intentos)->toBe(4);
});

it('no reintenta otros errores, como una base inexistente', function () {
    $conector = conectorQueFalla(99, 'SQLSTATE[HY000] [1049] Unknown database');

    expect(fn () => $conector->createConnection('', [], []))->toThrow(PDOException::class, 'Unknown database')
        ->and($conector->intentos)->toBe(1);
});

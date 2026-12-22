<?php

namespace App\Database;

use Illuminate\Database\Connectors\MySqlConnector;
use Throwable;

/**
 * El hosting rechaza conexiones a MySQL cuando llegan varias juntas. El rechazo
 * es inmediato y dura milisegundos, así que esperar un poco suele alcanzar.
 */
class ConectorMysqlConReintento extends MySqlConnector
{
    private const RECHAZO = '[2002] Operation not permitted';

    private const INTENTOS = 4;

    public function createConnection($dsn, array $config, array $options)
    {
        return retry(
            self::INTENTOS,
            fn () => parent::createConnection($dsn, $config, $options),
            // Espera al azar: las visitas rechazadas juntas no vuelven a chocar juntas.
            fn (int $intento): int => random_int(40, 120) * $intento,
            fn (Throwable $e): bool => str_contains($e->getMessage(), self::RECHAZO),
        );
    }
}

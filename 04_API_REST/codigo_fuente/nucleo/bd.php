<?php
/**
 * MOTORED 360 – Conexión a MariaDB con PDO.
 *
 * Una sola conexión por petición. Sin prepares emulados: las consultas viajan
 * preparadas de verdad al servidor.
 */

declare(strict_types=1);

function conexion(): PDO
{
    static $conexion = null;

    if ($conexion instanceof PDO) {
        return $conexion;
    }

    $bd = configuracion()['bd'];

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) $bd['servidor'],
        (int) $bd['puerto'],
        (string) $bd['base'],
        (string) $bd['juego_caracteres']
    );

    $conexion = new PDO(
        $dsn,
        (string) $bd['usuario'],
        (string) $bd['contrasena'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $conexion;
}

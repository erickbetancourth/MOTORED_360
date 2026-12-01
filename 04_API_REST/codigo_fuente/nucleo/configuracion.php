<?php
/**
 * MOTORED 360 – Carga de la configuración.
 *
 * config.php no se versiona: cada máquina copia config.ejemplo.php y rellena
 * los valores reales.
 */

declare(strict_types=1);

/**
 * Devuelve la configuración del proyecto, cargada una sola vez.
 *
 * @return array{bd: array<string, mixed>, jwt: array<string, mixed>}
 */
function configuracion(): array
{
    static $configuracion = null;

    if (is_array($configuracion)) {
        return $configuracion;
    }

    $archivo = dirname(__DIR__, 3) . '/config.php';

    if (!is_file($archivo)) {
        throw new ErrorHttp('Falta config.php en la raíz del proyecto. Copie config.ejemplo.php.', 500);
    }

    $datos = require $archivo;

    if (!is_array($datos) || !isset($datos['bd'], $datos['jwt'])) {
        throw new ErrorHttp('config.php no tiene la estructura esperada.', 500);
    }

    $configuracion = $datos;

    return $configuracion;
}

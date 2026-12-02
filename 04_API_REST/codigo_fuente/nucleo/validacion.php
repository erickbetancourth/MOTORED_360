<?php
/**
 * MOTORED 360 – Validación de los campos que llegan en el cuerpo JSON.
 *
 * Todos los validadores lanzan ErrorHttp 400 con un mensaje en español y
 * devuelven el valor ya normalizado (texto recortado, entero o decimal).
 */

declare(strict_types=1);

/**
 * @param array<string, mixed> $datos
 */
function campoTexto(array $datos, string $campo, string $etiqueta, int $minimo, int $maximo): string
{
    $valor = trim((string) ($datos[$campo] ?? ''));
    $largo = strlen($valor);

    if ($largo < $minimo || $largo > $maximo) {
        throw new ErrorHttp(
            sprintf('El campo %s debe tener entre %d y %d caracteres.', $etiqueta, $minimo, $maximo),
            400
        );
    }

    return $valor;
}

/**
 * @param array<string, mixed> $datos
 */
function campoEntero(array $datos, string $campo, string $etiqueta, int $minimo, int $maximo): int
{
    $valor = $datos[$campo] ?? null;
    $entero = filter_var($valor, FILTER_VALIDATE_INT);

    if ($entero === false || $entero < $minimo || $entero > $maximo) {
        throw new ErrorHttp(
            sprintf('El campo %s debe ser un número entero entre %d y %d.', $etiqueta, $minimo, $maximo),
            400
        );
    }

    return $entero;
}

/**
 * @param array<string, mixed> $datos
 */
function campoDecimal(array $datos, string $campo, string $etiqueta, float $minimo, float $maximo): float
{
    $valor = $datos[$campo] ?? null;

    if (!is_numeric($valor)) {
        throw new ErrorHttp(sprintf('El campo %s debe ser un número.', $etiqueta), 400);
    }

    $numero = (float) $valor;

    if ($numero <= $minimo) {
        throw new ErrorHttp(sprintf('El campo %s debe ser mayor que %s.', $etiqueta, $minimo), 400);
    }

    if ($numero > $maximo) {
        throw new ErrorHttp(sprintf('El campo %s no puede superar %s.', $etiqueta, $maximo), 400);
    }

    return round($numero, 2);
}

<?php
/**
 * MOTORED 360 – Respuestas JSON de la API.
 *
 * Éxito: 200, 201 o 204. Error: {"error": "mensaje"} con su código HTTP.
 */

declare(strict_types=1);

function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($datos, JSON_UNESCAPED_UNICODE);

    exit;
}

function responderError(string $mensaje, int $codigo): void
{
    responder(['error' => $mensaje], $codigo);
}

/**
 * Respuesta 204 sin cuerpo (por ejemplo, tras un borrado correcto).
 */
function responderSinContenido(): void
{
    http_response_code(204);

    exit;
}

/**
 * Lee el cuerpo de la petición como JSON.
 *
 * @return array<string, mixed>
 */
function leerJson(): array
{
    $cuerpo = file_get_contents('php://input');

    if ($cuerpo === false || trim($cuerpo) === '') {
        return [];
    }

    $datos = json_decode($cuerpo, true);

    if (!is_array($datos)) {
        throw new ErrorHttp('El cuerpo de la petición debe ser JSON válido.', 400);
    }

    return $datos;
}

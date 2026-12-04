<?php
/**
 * MOTORED 360 – Integración (fachada).
 *
 * Puerta de entrada única de /motored360/integracion/. Reenvía el mismo JWT que
 * llega del cliente hacia REST y SOAP; no emite tokens nuevos (SDD, sección 19,
 * supuesto 12).
 *
 * Rutas:
 *   POST venta-completa
 *   GET  ventas/{id}
 *   GET  motos/{id}/mantenimientos
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/04_API_REST/codigo_fuente/nucleo/arranque.php';
require_once dirname(__DIR__) . '/patron_fachada/cliente_http.php';
require_once dirname(__DIR__) . '/patron_fachada/cliente_rest.php';
require_once dirname(__DIR__) . '/patron_adaptador/adaptador_soap.php';
require_once dirname(__DIR__) . '/patron_fachada/fachada.php';

$ruta = trim((string) ($_GET['ruta'] ?? ''), '/');
$metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

try {
    if ($ruta === '') {
        responder([
            'servicio' => 'integracion',
            'estado' => 'ok',
            'autenticacion' => tokenDeCabecera() !== null ? 'presente' : 'ausente',
        ]);
    }

    if ($ruta === 'venta-completa') {
        $sesion = exigirRol(['administrador', 'vendedor']);

        if ($metodo !== 'POST') {
            throw new ErrorHttp('Método no permitido para esta ruta.', 400);
        }

        responder(fachadaDeLaPeticion()->ventaCompleta(leerJson(), $sesion), 201);
    }

    if (preg_match('#^ventas/(\d+)$#', $ruta, $partes) === 1) {
        exigirRol(['administrador', 'vendedor']);

        if ($metodo !== 'GET') {
            throw new ErrorHttp('Método no permitido para esta ruta.', 400);
        }

        responder(fachadaDeLaPeticion()->verVenta((int) $partes[1]));
    }

    if (preg_match('#^motos/(\d+)/mantenimientos$#', $ruta, $partes) === 1) {
        exigirRol(['administrador', 'tecnico']);

        if ($metodo !== 'GET') {
            throw new ErrorHttp('Método no permitido para esta ruta.', 400);
        }

        responder(fachadaDeLaPeticion()->mantenimientosDeMoto((int) $partes[1]));
    }

    throw new ErrorHttp('Ruta no encontrada.', 404);
} catch (ErrorHttp $e) {
    responderError($e->getMessage(), $e->codigoHttp());
} catch (Throwable $e) {
    error_log('MOTORED 360 – Integración: ' . $e->getMessage());

    responderError('Error interno del servidor.', 500);
}

/**
 * Construye la fachada con el mismo token de la petición.
 */
function fachadaDeLaPeticion(): Fachada
{
    $token = tokenDeCabecera();

    if ($token === null) {
        throw new ErrorHttp('Falta el token de autenticación.', 401);
    }

    $base = urlBasePublica();

    return new Fachada(
        new ClienteRest($base . '/api', $token),
        new AdaptadorSoap($base . '/soap/', $token)
    );
}

<?php
/**
 * MOTORED 360 – API REST.
 *
 * Puerta de entrada única de /motored360/api/. La subruta llega en $_GET['ruta']
 * gracias al .htaccess de la raíz. Aquí se traducen los errores del núcleo al
 * formato {"error": "mensaje"} con su código HTTP.
 */

declare(strict_types=1);

require_once __DIR__ . '/nucleo/arranque.php';

require_once __DIR__ . '/auth/login.php';

$ruta = trim((string) ($_GET['ruta'] ?? ''), '/');

try {
    if ($ruta === '') {
        responder([
            'servicio' => 'api',
            'estado' => 'ok',
            'autenticacion' => tokenDeCabecera() !== null ? 'presente' : 'ausente',
        ]);
    }

    if ($ruta === 'auth/login') {
        iniciarSesion();
    }

    throw new ErrorHttp('Ruta no encontrada.', 404);
} catch (ErrorHttp $e) {
    responderError($e->getMessage(), $e->codigoHttp());
} catch (Throwable $e) {
    error_log('MOTORED 360 – API: ' . $e->getMessage());

    responderError('Error interno del servidor.', 500);
}

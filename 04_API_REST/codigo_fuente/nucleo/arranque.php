<?php
/**
 * MOTORED 360 – Arranque de la API REST.
 *
 * Apaga la salida de errores al cliente, carga las dependencias de Composer y
 * el núcleo compartido. El servicio SOAP reutilizará el mismo núcleo (fase 5).
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$raiz = dirname(__DIR__, 3);

$autoload = $raiz . '/vendor/autoload.php';

if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Faltan las dependencias. Ejecute composer install.'], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once $autoload;

require_once __DIR__ . '/errores.php';
require_once __DIR__ . '/configuracion.php';
require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/respuestas.php';
require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/autorizacion.php';
require_once __DIR__ . '/bitacora.php';

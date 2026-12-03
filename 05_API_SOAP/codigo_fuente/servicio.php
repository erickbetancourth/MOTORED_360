<?php
/**
 * MOTORED 360 – Punto de entrada del servicio SOAP.
 *
 * SoapServer en modo WSDL con 05_API_SOAP/servicio.wsdl. El token JWT viaja en
 * la cabecera Authorization: Bearer. Las operaciones viven en ServicioSoap y
 * reutilizan el nucleo compartido de la API REST (PDO, JWT, roles y bitacora).
 *
 * El WSDL tambien se publica para Postman y zeep en /motored360/soap/?wsdl.
 */

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// El WSDL cambia durante el desarrollo: sin cache de PHP.
ini_set('soap.wsdl_cache_enabled', '0');
ini_set('soap.wsdl_cache_ttl', '0');

$raiz = dirname(__DIR__, 2);
$wsdl = dirname(__DIR__) . '/servicio.wsdl';

if (!is_file($raiz . '/vendor/autoload.php')) {
    respuestaFaultSoap('Server.Interno', 'Faltan las dependencias. Ejecute composer install.');
}

if (isset($_GET['wsdl'])) {
    if (!is_file($wsdl)) {
        respuestaFaultSoap('Server.Interno', 'No se encontro servicio.wsdl.');
    }

    header('Content-Type: text/xml; charset=utf-8');
    readfile($wsdl);

    exit;
}

require_once $raiz . '/04_API_REST/codigo_fuente/nucleo/arranque.php';
require_once __DIR__ . '/servicio_soap.php';
require_once __DIR__ . '/ventas.php';
require_once __DIR__ . '/mantenimiento.php';

try {
    $servidor = new SoapServer($wsdl, ['encoding' => 'UTF-8']);
    $servidor->setClass('ServicioSoap');
    $servidor->handle();
} catch (Throwable $e) {
    error_log('MOTORED 360 – SOAP: ' . $e->getMessage());

    respuestaFaultSoap('Server.Interno', 'Error interno del servicio.');
}

/**
 * Respuesta de fallo cuando ni siquiera se pudo arrancar el SoapServer.
 */
function respuestaFaultSoap(string $codigo, string $mensaje): void
{
    header('Content-Type: text/xml; charset=utf-8', true, 500);

    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n",
        '<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">',
        '<SOAP-ENV:Body><SOAP-ENV:Fault>',
        '<faultcode>', htmlspecialchars($codigo, ENT_XML1, 'UTF-8'), '</faultcode>',
        '<faultstring>', htmlspecialchars($mensaje, ENT_XML1, 'UTF-8'), '</faultstring>',
        '</SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>';

    exit;
}

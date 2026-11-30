<?php
/**
 * MOTORED 360 – Servicio SOAP.
 * Punto de entrada provisional de la fase 0. En la fase 5 se convierte en
 * new SoapServer("servicio.wsdl") con las operaciones de Ventas y Mantenimiento.
 *
 * Cabecera esperada: Authorization: Bearer <JWT>
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$autorizacion = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

echo json_encode(
    [
        'servicio'      => 'soap',
        'estado'        => 'ok',
        'autenticacion' => $autorizacion !== '' ? 'presente' : 'ausente',
    ],
    JSON_UNESCAPED_UNICODE
);

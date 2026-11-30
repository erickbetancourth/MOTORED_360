<?php
/**
 * MOTORED 360 – Integración (fachada).
 * Front controller provisional de la fase 0. En la fase 6 se convierte en la
 * fachada con orquestador y adaptador SOAP a JSON.
 *
 * Subruta solicitada: $_GET['ruta'] (por ejemplo "venta-completa").
 * Cabecera esperada:  Authorization: Bearer <JWT>
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$autorizacion = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

echo json_encode(
    [
        'servicio'      => 'integracion',
        'estado'        => 'ok',
        'autenticacion' => $autorizacion !== '' ? 'presente' : 'ausente',
    ],
    JSON_UNESCAPED_UNICODE
);

<?php
/**
 * MOTORED 360 – API REST.
 * Front controller provisional de la fase 0. Se sustituye en la fase 3
 * (núcleo, login y usuarios) y se amplía en la fase 4.
 *
 * Subruta solicitada: $_GET['ruta'] (por ejemplo "auth/login").
 * Cabecera esperada:  Authorization: Bearer <JWT>
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$autorizacion = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

echo json_encode(
    [
        'servicio'      => 'api',
        'estado'        => 'ok',
        'autenticacion' => $autorizacion !== '' ? 'presente' : 'ausente',
    ],
    JSON_UNESCAPED_UNICODE
);

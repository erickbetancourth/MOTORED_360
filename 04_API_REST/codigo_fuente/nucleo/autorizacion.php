<?php
/**
 * MOTORED 360 – Autorización por rol.
 *
 * Toda ruta protegida llama a exigirRol() con los roles de la matriz del SDD
 * (sección 11). La cabecera Authorization llega a PHP gracias a la regla
 * E=HTTP_AUTHORIZATION del .htaccess de la raíz.
 */

declare(strict_types=1);

/**
 * Extrae el token de "Authorization: Bearer <token>".
 */
function tokenDeCabecera(): ?string
{
    $cabecera = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');

    if ($cabecera === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $nombre => $valor) {
            if (strcasecmp((string) $nombre, 'Authorization') === 0) {
                $cabecera = (string) $valor;
                break;
            }
        }
    }

    if (preg_match('/^Bearer\s+(\S+)$/i', trim($cabecera), $partes) !== 1) {
        return null;
    }

    return $partes[1];
}

/**
 * Exige un token válido con uno de los roles indicados.
 *
 * @param list<string> $roles
 * @return array<string, mixed> Claims del token.
 */
function exigirRol(array $roles): array
{
    $token = tokenDeCabecera();

    if ($token === null) {
        throw new ErrorHttp('Falta el token de autenticación.', 401);
    }

    $carga = validarToken($token);
    $rol = (string) ($carga['rol'] ?? '');

    if (!in_array($rol, $roles, true)) {
        throw new ErrorHttp('No tiene permiso para esta operación.', 403);
    }

    return $carga;
}

/**
 * Identificador del usuario que ejecuta la operación, según el token.
 *
 * @param array<string, mixed> $sesion Claims devueltos por exigirRol().
 */
function actorDeSesion(array $sesion): int
{
    return (int) ($sesion['sub'] ?? 0);
}

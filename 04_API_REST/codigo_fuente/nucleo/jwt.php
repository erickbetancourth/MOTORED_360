<?php
/**
 * MOTORED 360 – Emisión y validación de JWT (HS256) con firebase/php-jwt.
 *
 * Claims: iss, sub (id del usuario), usuario, rol, iat y exp (1 hora por defecto).
 * No se escribe criptografía propia: todo el trabajo lo hace la librería.
 */

declare(strict_types=1);

use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Emite un token para el usuario indicado.
 *
 * @param array<string, mixed> $usuario Fila con id, usuario y rol.
 * @return array{token: string, expira_en: int, rol: string}
 */
function generarToken(array $usuario): array
{
    $jwt = configuracion()['jwt'];
    $ahora = time();
    $expira = $ahora + (int) $jwt['duracion'];

    $carga = [
        'iss' => (string) $jwt['emisor'],
        'sub' => (int) $usuario['id'],
        'usuario' => (string) $usuario['usuario'],
        'rol' => (string) $usuario['rol'],
        'iat' => $ahora,
        'exp' => $expira,
    ];

    return [
        'token' => JWT::encode($carga, (string) $jwt['clave'], (string) $jwt['algoritmo']),
        'expira_en' => $expira,
        'rol' => (string) $usuario['rol'],
    ];
}

/**
 * Valida el token y devuelve sus claims.
 *
 * @return array<string, mixed>
 */
function validarToken(string $token): array
{
    $jwt = configuracion()['jwt'];

    try {
        $carga = JWT::decode($token, new Key((string) $jwt['clave'], (string) $jwt['algoritmo']));
    } catch (ExpiredException $e) {
        throw new ErrorHttp('El token expiró. Inicie sesión de nuevo.', 401);
    } catch (Throwable $e) {
        throw new ErrorHttp('Token inválido.', 401);
    }

    return (array) $carga;
}

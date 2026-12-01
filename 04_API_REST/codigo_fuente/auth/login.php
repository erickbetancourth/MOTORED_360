<?php
/**
 * MOTORED 360 – Inicio de sesión (RF09, RF10).
 *
 * POST /motored360/api/auth/login
 * Cuerpo: {"usuario": "...", "contrasena": "..."}
 * Respuesta: token, expira_en, rol, usuario y nombre.
 */

declare(strict_types=1);

function iniciarSesion(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        throw new ErrorHttp('Use POST para iniciar sesión.', 400);
    }

    $datos = leerJson();
    $usuario = trim((string) ($datos['usuario'] ?? ''));
    $contrasena = (string) ($datos['contrasena'] ?? '');

    if ($usuario === '' || $contrasena === '') {
        throw new ErrorHttp('Usuario y contraseña son obligatorios.', 400);
    }

    $sentencia = conexion()->prepare(
        'SELECT id, usuario, password_hash, nombre, rol, activo
         FROM usuarios
         WHERE usuario = :usuario
         LIMIT 1'
    );
    $sentencia->execute(['usuario' => $usuario]);
    $fila = $sentencia->fetch();

    if ($fila === false || !password_verify($contrasena, (string) $fila['password_hash'])) {
        registrarActividad(null, 'iniciar_sesion', 'auth', 'fallido', 'usuario: ' . $usuario);

        throw new ErrorHttp('Credenciales inválidas.', 401);
    }

    if ((int) $fila['activo'] !== 1) {
        registrarActividad((int) $fila['id'], 'iniciar_sesion', 'auth', 'fallido', 'usuario inactivo');

        throw new ErrorHttp('El usuario está inactivo.', 403);
    }

    $token = generarToken($fila);

    registrarActividad((int) $fila['id'], 'iniciar_sesion', 'auth', 'exitoso');

    responder([
        'token' => $token['token'],
        'expira_en' => $token['expira_en'],
        'rol' => $token['rol'],
        'usuario' => $fila['usuario'],
        'nombre' => $fila['nombre'],
    ]);
}

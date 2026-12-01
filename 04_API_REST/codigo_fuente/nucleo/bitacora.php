<?php
/**
 * MOTORED 360 – Bitácora de actividad.
 *
 * Se registra todo inicio de sesión (exitoso o fallido) y toda operación de
 * escritura. Si la bitácora falla, la operación principal no se cae: el error
 * queda en el log de Apache.
 */

declare(strict_types=1);

function registrarActividad(
    ?int $usuarioId,
    string $accion,
    string $recurso,
    string $resultado,
    ?string $detalle = null
): void {
    try {
        $sentencia = conexion()->prepare(
            'INSERT INTO bitacora (usuario_id, accion, recurso, resultado, detalle)
             VALUES (:usuario_id, :accion, :recurso, :resultado, :detalle)'
        );

        $sentencia->execute([
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'recurso' => $recurso,
            'resultado' => $resultado,
            'detalle' => $detalle,
        ]);
    } catch (Throwable $e) {
        error_log('MOTORED 360 – no se pudo registrar en la bitácora: ' . $e->getMessage());
    }
}

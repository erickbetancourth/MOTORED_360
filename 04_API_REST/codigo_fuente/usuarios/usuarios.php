<?php
/**
 * MOTORED 360 – Administración de usuarios y roles (RF09).
 *
 * GET    api/usuarios          Listar
 * GET    api/usuarios/{id}     Consultar
 * POST   api/usuarios          Crear
 * PUT    api/usuarios/{id}     Actualizar
 * DELETE api/usuarios/{id}     Eliminar
 *
 * Todas las rutas exigen rol administrador (matriz del SDD, sección 11).
 * Ninguna respuesta incluye el hash de la contraseña.
 */

declare(strict_types=1);

const ROLES_VALIDOS = ['administrador', 'vendedor', 'tecnico'];

function listarUsuarios(): void
{
    $sentencia = conexion()->query(
        'SELECT id, usuario, nombre, rol, activo, creado_en FROM usuarios ORDER BY id'
    );

    responder($sentencia->fetchAll());
}

function verUsuario(int $id): void
{
    responder(buscarUsuario($id));
}

function crearUsuario(array $sesion): void
{
    $datos = leerJson();

    $usuario = campoTexto($datos, 'usuario', 'usuario', 3, 50);

    if (preg_match('/^[A-Za-z0-9._-]+$/', $usuario) !== 1) {
        throw new ErrorHttp('El usuario solo admite letras, números, punto, guion y guion bajo.', 400);
    }

    $nombre = campoTexto($datos, 'nombre', 'nombre', 3, 100);
    $contrasena = campoTexto($datos, 'contrasena', 'contraseña', 8, 72);
    $rol = rolValido($datos);
    $activo = activoValido($datos, true);

    $sentencia = conexion()->prepare(
        'INSERT INTO usuarios (usuario, password_hash, nombre, rol, activo)
         VALUES (:usuario, :hash, :nombre, :rol, :activo)'
    );

    try {
        $sentencia->execute([
            'usuario' => $usuario,
            'hash' => password_hash($contrasena, PASSWORD_DEFAULT),
            'nombre' => $nombre,
            'rol' => $rol,
            'activo' => $activo,
        ]);
    } catch (PDOException $e) {
        if (esDuplicado($e)) {
            registrarActividad(actor($sesion), 'crear_usuario', 'usuarios', 'fallido', 'usuario duplicado: ' . $usuario);

            throw new ErrorHttp('Ya existe un usuario con ese nombre de usuario.', 409);
        }

        throw $e;
    }

    $id = (int) conexion()->lastInsertId();

    registrarActividad(actor($sesion), 'crear_usuario', 'usuarios', 'exitoso', 'id: ' . $id);

    responder([
        'id' => $id,
        'usuario' => $usuario,
        'nombre' => $nombre,
        'rol' => $rol,
        'activo' => $activo,
    ], 201);
}

function actualizarUsuario(array $sesion, int $id): void
{
    buscarUsuario($id);

    $datos = leerJson();
    $cambios = [];
    $parametros = ['id' => $id];

    if (array_key_exists('usuario', $datos)) {
        $usuario = campoTexto($datos, 'usuario', 'usuario', 3, 50);

        if (preg_match('/^[A-Za-z0-9._-]+$/', $usuario) !== 1) {
            throw new ErrorHttp('El usuario solo admite letras, números, punto, guion y guion bajo.', 400);
        }

        $cambios[] = 'usuario = :usuario';
        $parametros['usuario'] = $usuario;
    }

    if (array_key_exists('nombre', $datos)) {
        $cambios[] = 'nombre = :nombre';
        $parametros['nombre'] = campoTexto($datos, 'nombre', 'nombre', 3, 100);
    }

    if (array_key_exists('rol', $datos)) {
        $cambios[] = 'rol = :rol';
        $parametros['rol'] = rolValido($datos);
    }

    if (array_key_exists('activo', $datos)) {
        $cambios[] = 'activo = :activo';
        $parametros['activo'] = activoValido($datos, true);
    }

    if (array_key_exists('contrasena', $datos)) {
        $cambios[] = 'password_hash = :hash';
        $parametros['hash'] = password_hash(campoTexto($datos, 'contrasena', 'contraseña', 8, 72), PASSWORD_DEFAULT);
    }

    if ($cambios === []) {
        throw new ErrorHttp('No hay campos para actualizar.', 400);
    }

    $sentencia = conexion()->prepare(
        'UPDATE usuarios SET ' . implode(', ', $cambios) . ' WHERE id = :id'
    );

    try {
        $sentencia->execute($parametros);
    } catch (PDOException $e) {
        if (esDuplicado($e)) {
            throw new ErrorHttp('Ya existe un usuario con ese nombre de usuario.', 409);
        }

        throw $e;
    }

    registrarActividad(actor($sesion), 'actualizar_usuario', 'usuarios/' . $id, 'exitoso');

    responder(buscarUsuario($id));
}

function eliminarUsuario(array $sesion, int $id): void
{
    buscarUsuario($id);

    if ($id === actor($sesion)) {
        throw new ErrorHttp('No puede eliminar su propio usuario.', 409);
    }

    $sentencia = conexion()->prepare('DELETE FROM usuarios WHERE id = :id');

    try {
        $sentencia->execute(['id' => $id]);
    } catch (PDOException $e) {
        if (esClaveForanea($e)) {
            registrarActividad(actor($sesion), 'eliminar_usuario', 'usuarios/' . $id, 'fallido', 'tiene registros asociados');

            throw new ErrorHttp('No se puede eliminar: el usuario tiene ventas o mantenimientos registrados.', 409);
        }

        throw $e;
    }

    registrarActividad(actor($sesion), 'eliminar_usuario', 'usuarios/' . $id, 'exitoso');

    responderSinContenido();
}

/**
 * @return array<string, mixed>
 */
function buscarUsuario(int $id): array
{
    $sentencia = conexion()->prepare(
        'SELECT id, usuario, nombre, rol, activo, creado_en FROM usuarios WHERE id = :id'
    );
    $sentencia->execute(['id' => $id]);
    $fila = $sentencia->fetch();

    if ($fila === false) {
        throw new ErrorHttp('El usuario no existe.', 404);
    }

    return $fila;
}

/**
 * @param array<string, mixed> $datos
 */
function campoTexto(array $datos, string $campo, string $etiqueta, int $minimo, int $maximo): string
{
    $valor = trim((string) ($datos[$campo] ?? ''));
    $largo = strlen($valor);

    if ($largo < $minimo || $largo > $maximo) {
        throw new ErrorHttp(
            sprintf('El campo %s debe tener entre %d y %d caracteres.', $etiqueta, $minimo, $maximo),
            400
        );
    }

    return $valor;
}

/**
 * @param array<string, mixed> $datos
 */
function rolValido(array $datos): string
{
    $rol = (string) ($datos['rol'] ?? '');

    if (!in_array($rol, ROLES_VALIDOS, true)) {
        throw new ErrorHttp('El rol debe ser administrador, vendedor o tecnico.', 400);
    }

    return $rol;
}

/**
 * @param array<string, mixed> $datos
 */
function activoValido(array $datos, bool $porDefecto): int
{
    if (!array_key_exists('activo', $datos)) {
        return $porDefecto ? 1 : 0;
    }

    $activo = filter_var($datos['activo'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

    if ($activo === null) {
        throw new ErrorHttp('El campo activo debe ser verdadero o falso.', 400);
    }

    return $activo ? 1 : 0;
}

/**
 * Identificador del usuario que ejecuta la operación, según el token.
 *
 * @param array<string, mixed> $sesion
 */
function actor(array $sesion): int
{
    return (int) ($sesion['sub'] ?? 0);
}

function esDuplicado(PDOException $e): bool
{
    return (int) ($e->errorInfo[1] ?? 0) === 1062
        || str_contains(strtoupper($e->getMessage()), 'UNIQUE');
}

function esClaveForanea(PDOException $e): bool
{
    return (int) ($e->errorInfo[1] ?? 0) === 1451
        || str_contains(strtoupper($e->getMessage()), 'FOREIGN KEY');
}

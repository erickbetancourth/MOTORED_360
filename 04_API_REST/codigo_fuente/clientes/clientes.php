<?php
/**
 * MOTORED 360 – Clientes y su historial de compras (RF02).
 *
 * GET    api/clientes               Listar
 * GET    api/clientes/{id}          Consultar
 * GET    api/clientes/{id}/ventas   Historial de compras (administrador, vendedor)
 * POST   api/clientes               Crear      (administrador, vendedor)
 * PUT    api/clientes/{id}          Actualizar (administrador, vendedor)
 * DELETE api/clientes/{id}          Eliminar   (administrador)
 *
 * El documento es único; se responde 409 si se repite o si el cliente tiene
 * ventas y no se puede borrar.
 */

declare(strict_types=1);

function listarClientes(): void
{
    $sentencia = conexion()->query(
        'SELECT id, documento, nombre, telefono, correo FROM clientes ORDER BY nombre, id'
    );

    responder($sentencia->fetchAll());
}

function verCliente(int $id): void
{
    responder(buscarCliente($id));
}

function crearCliente(array $sesion): void
{
    $datos = leerJson();

    [$documento, $nombre, $telefono, $correo] = datosCliente($datos);

    $sentencia = conexion()->prepare(
        'INSERT INTO clientes (documento, nombre, telefono, correo)
         VALUES (:documento, :nombre, :telefono, :correo)'
    );

    try {
        $sentencia->execute([
            'documento' => $documento,
            'nombre' => $nombre,
            'telefono' => $telefono,
            'correo' => $correo,
        ]);
    } catch (PDOException $e) {
        if (esDuplicado($e)) {
            registrarActividad(
                actorDeSesion($sesion),
                'crear_cliente',
                'clientes',
                'fallido',
                'documento duplicado: ' . $documento
            );

            throw new ErrorHttp('Ya existe un cliente con ese documento.', 409);
        }

        throw $e;
    }

    $id = (int) conexion()->lastInsertId();

    registrarActividad(actorDeSesion($sesion), 'crear_cliente', 'clientes', 'exitoso', 'id: ' . $id);

    responder(buscarCliente($id), 201);
}

function actualizarCliente(array $sesion, int $id): void
{
    $actual = buscarCliente($id);
    $datos = leerJson();

    if ($datos === []) {
        throw new ErrorHttp('No hay campos para actualizar.', 400);
    }

    $documento = array_key_exists('documento', $datos)
        ? documentoValido($datos)
        : (string) $actual['documento'];

    $nombre = array_key_exists('nombre', $datos)
        ? campoTexto($datos, 'nombre', 'nombre', 3, 100)
        : (string) $actual['nombre'];

    $telefono = array_key_exists('telefono', $datos)
        ? telefonoValido($datos)
        : (string) $actual['telefono'];

    $correo = array_key_exists('correo', $datos)
        ? correoValido($datos)
        : (string) $actual['correo'];

    $sentencia = conexion()->prepare(
        'UPDATE clientes
         SET documento = :documento, nombre = :nombre, telefono = :telefono, correo = :correo
         WHERE id = :id'
    );

    try {
        $sentencia->execute([
            'documento' => $documento,
            'nombre' => $nombre,
            'telefono' => $telefono,
            'correo' => $correo,
            'id' => $id,
        ]);
    } catch (PDOException $e) {
        if (esDuplicado($e)) {
            throw new ErrorHttp('Ya existe un cliente con ese documento.', 409);
        }

        throw $e;
    }

    registrarActividad(actorDeSesion($sesion), 'actualizar_cliente', 'clientes/' . $id, 'exitoso');

    responder(buscarCliente($id));
}

function eliminarCliente(array $sesion, int $id): void
{
    buscarCliente($id);

    $sentencia = conexion()->prepare('DELETE FROM clientes WHERE id = :id');

    try {
        $sentencia->execute(['id' => $id]);
    } catch (PDOException $e) {
        if (esClaveForanea($e)) {
            registrarActividad(
                actorDeSesion($sesion),
                'eliminar_cliente',
                'clientes/' . $id,
                'fallido',
                'tiene ventas registradas'
            );

            throw new ErrorHttp('No se puede eliminar: el cliente tiene ventas registradas.', 409);
        }

        throw $e;
    }

    registrarActividad(actorDeSesion($sesion), 'eliminar_cliente', 'clientes/' . $id, 'exitoso');

    responderSinContenido();
}

function ventasDeCliente(int $id): void
{
    buscarCliente($id);

    $sentencia = conexion()->prepare(
        'SELECT v.id, v.moto_id, m.marca, m.modelo, v.cantidad, v.precio_unitario,
                v.total, v.estado, v.fecha
         FROM ventas v
         INNER JOIN motos m ON m.id = v.moto_id
         WHERE v.cliente_id = :id
         ORDER BY v.fecha DESC, v.id DESC'
    );
    $sentencia->execute(['id' => $id]);

    responder($sentencia->fetchAll());
}

/**
 * @return array<string, mixed>
 */
function buscarCliente(int $id): array
{
    $sentencia = conexion()->prepare(
        'SELECT id, documento, nombre, telefono, correo FROM clientes WHERE id = :id'
    );
    $sentencia->execute(['id' => $id]);
    $fila = $sentencia->fetch();

    if ($fila === false) {
        throw new ErrorHttp('El cliente no existe.', 404);
    }

    return $fila;
}

/**
 * Valida los cuatro campos obligatorios de un cliente nuevo.
 *
 * @param array<string, mixed> $datos
 * @return array{0: string, 1: string, 2: string, 3: string}
 */
function datosCliente(array $datos): array
{
    return [
        documentoValido($datos),
        campoTexto($datos, 'nombre', 'nombre', 3, 100),
        telefonoValido($datos),
        correoValido($datos),
    ];
}

/**
 * @param array<string, mixed> $datos
 */
function documentoValido(array $datos): string
{
    $documento = campoTexto($datos, 'documento', 'documento', 3, 20);

    if (preg_match('/^[A-Za-z0-9.-]+$/', $documento) !== 1) {
        throw new ErrorHttp('El documento solo admite letras, números, punto y guion.', 400);
    }

    return $documento;
}

/**
 * @param array<string, mixed> $datos
 */
function telefonoValido(array $datos): string
{
    $telefono = campoTexto($datos, 'telefono', 'teléfono', 7, 20);

    if (preg_match('/^[0-9+()\s-]+$/', $telefono) !== 1) {
        throw new ErrorHttp('El teléfono solo admite números, espacios, +, -, ( y ).', 400);
    }

    return $telefono;
}

/**
 * @param array<string, mixed> $datos
 */
function correoValido(array $datos): string
{
    $correo = campoTexto($datos, 'correo', 'correo', 5, 100);

    if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
        throw new ErrorHttp('El correo no tiene un formato válido.', 400);
    }

    return $correo;
}

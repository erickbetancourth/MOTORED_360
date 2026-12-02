<?php
/**
 * MOTORED 360 – Inventario de motos (RF01, RF03).
 *
 * GET    api/motos                      Listar catálogo
 * GET    api/motos/{id}                 Consultar una moto
 * GET    api/motos/{id}/disponibilidad  Stock y estado
 * POST   api/motos                      Crear            (administrador)
 * PUT    api/motos/{id}                 Actualizar       (administrador)
 * DELETE api/motos/{id}                 Eliminar         (administrador)
 * POST   api/motos/{id}/descontar       Descuento atómico (administrador, vendedor)
 * POST   api/motos/{id}/reponer         Reposición        (administrador, vendedor)
 *
 * El estado "Disponible"/"Agotada" se deriva del stock: solo "Inactiva" se fija
 * a mano. Así nunca se incumple la restricción chk_motos_estado_stock.
 */

declare(strict_types=1);

const ESTADOS_MOTO = ['Disponible', 'Agotada', 'Inactiva'];

const PRECIO_MAXIMO = 99999999.99;

const STOCK_MAXIMO = 1000000;

function listarMotos(): void
{
    $sentencia = conexion()->query(
        'SELECT id, marca, modelo, anio, cilindraje, precio, stock, estado
         FROM motos
         ORDER BY marca, modelo, id'
    );

    responder($sentencia->fetchAll());
}

function verMoto(int $id): void
{
    responder(buscarMoto($id));
}

function disponibilidadMoto(int $id): void
{
    $moto = buscarMoto($id);
    $stock = (int) $moto['stock'];

    responder([
        'id' => (int) $moto['id'],
        'marca' => $moto['marca'],
        'modelo' => $moto['modelo'],
        'stock' => $stock,
        'estado' => $moto['estado'],
        'disponible' => $moto['estado'] === 'Disponible' && $stock > 0,
    ]);
}

function crearMoto(array $sesion): void
{
    $datos = leerJson();

    $marca = campoTexto($datos, 'marca', 'marca', 2, 50);
    $modelo = campoTexto($datos, 'modelo', 'modelo', 2, 50);
    $anio = campoEntero($datos, 'anio', 'año', 1950, 2100);
    $cilindraje = campoEntero($datos, 'cilindraje', 'cilindraje', 50, 2000);
    $precio = campoDecimal($datos, 'precio', 'precio', 0, PRECIO_MAXIMO);
    $stock = campoEntero($datos, 'stock', 'stock', 0, STOCK_MAXIMO);
    $estado = estadoMoto($stock, estadoSolicitado($datos));

    $sentencia = conexion()->prepare(
        'INSERT INTO motos (marca, modelo, anio, cilindraje, precio, stock, estado)
         VALUES (:marca, :modelo, :anio, :cilindraje, :precio, :stock, :estado)'
    );

    $sentencia->execute([
        'marca' => $marca,
        'modelo' => $modelo,
        'anio' => $anio,
        'cilindraje' => $cilindraje,
        'precio' => $precio,
        'stock' => $stock,
        'estado' => $estado,
    ]);

    $id = (int) conexion()->lastInsertId();

    registrarActividad(actorDeSesion($sesion), 'crear_moto', 'motos', 'exitoso', 'id: ' . $id);

    responder(buscarMoto($id), 201);
}

function actualizarMoto(array $sesion, int $id): void
{
    $actual = buscarMoto($id);
    $datos = leerJson();

    if ($datos === []) {
        throw new ErrorHttp('No hay campos para actualizar.', 400);
    }

    $marca = array_key_exists('marca', $datos)
        ? campoTexto($datos, 'marca', 'marca', 2, 50)
        : (string) $actual['marca'];

    $modelo = array_key_exists('modelo', $datos)
        ? campoTexto($datos, 'modelo', 'modelo', 2, 50)
        : (string) $actual['modelo'];

    $anio = array_key_exists('anio', $datos)
        ? campoEntero($datos, 'anio', 'año', 1950, 2100)
        : (int) $actual['anio'];

    $cilindraje = array_key_exists('cilindraje', $datos)
        ? campoEntero($datos, 'cilindraje', 'cilindraje', 50, 2000)
        : (int) $actual['cilindraje'];

    $precio = array_key_exists('precio', $datos)
        ? campoDecimal($datos, 'precio', 'precio', 0, PRECIO_MAXIMO)
        : (float) $actual['precio'];

    $stock = array_key_exists('stock', $datos)
        ? campoEntero($datos, 'stock', 'stock', 0, STOCK_MAXIMO)
        : (int) $actual['stock'];

    $solicitado = array_key_exists('estado', $datos)
        ? estadoSolicitado($datos)
        : (string) $actual['estado'];

    $estado = estadoMoto($stock, $solicitado);

    $sentencia = conexion()->prepare(
        'UPDATE motos
         SET marca = :marca, modelo = :modelo, anio = :anio, cilindraje = :cilindraje,
             precio = :precio, stock = :stock, estado = :estado
         WHERE id = :id'
    );

    $sentencia->execute([
        'marca' => $marca,
        'modelo' => $modelo,
        'anio' => $anio,
        'cilindraje' => $cilindraje,
        'precio' => $precio,
        'stock' => $stock,
        'estado' => $estado,
        'id' => $id,
    ]);

    registrarActividad(actorDeSesion($sesion), 'actualizar_moto', 'motos/' . $id, 'exitoso');

    responder(buscarMoto($id));
}

function eliminarMoto(array $sesion, int $id): void
{
    buscarMoto($id);

    $sentencia = conexion()->prepare('DELETE FROM motos WHERE id = :id');

    try {
        $sentencia->execute(['id' => $id]);
    } catch (PDOException $e) {
        if (esClaveForanea($e)) {
            registrarActividad(
                actorDeSesion($sesion),
                'eliminar_moto',
                'motos/' . $id,
                'fallido',
                'tiene ventas o mantenimientos'
            );

            throw new ErrorHttp(
                'No se puede eliminar: la moto tiene ventas o mantenimientos registrados. Use el estado Inactiva.',
                409
            );
        }

        throw $e;
    }

    registrarActividad(actorDeSesion($sesion), 'eliminar_moto', 'motos/' . $id, 'exitoso');

    responderSinContenido();
}

function descontarStock(array $sesion, int $id): void
{
    $datos = leerJson();
    $cantidad = campoEntero($datos, 'cantidad', 'cantidad', 1, STOCK_MAXIMO);

    $moto = buscarMoto($id);

    if ($moto['estado'] === 'Inactiva') {
        throw new ErrorHttp('La moto está inactiva y no admite descuentos de stock.', 409);
    }

    $conexion = conexion();
    $conexion->beginTransaction();

    try {
        // chk_motos_estado_stock no admite "Disponible" con stock 0, así que la
        // moto se marca Agotada antes de restar cuando el descuento la vacía.
        $conexion->prepare(
            'UPDATE motos
             SET estado = \'Agotada\'
             WHERE id = :id AND stock = :cantidad AND estado <> \'Inactiva\''
        )->execute([
            'id' => $id,
            'cantidad' => $cantidad,
        ]);

        $sentencia = $conexion->prepare(
            'UPDATE motos
             SET stock = stock - :cantidad
             WHERE id = :id AND estado <> \'Inactiva\' AND stock >= :minimo'
        );

        $sentencia->execute([
            'cantidad' => $cantidad,
            'id' => $id,
            'minimo' => $cantidad,
        ]);

        if ($sentencia->rowCount() === 0) {
            $conexion->rollBack();

            registrarActividad(
                actorDeSesion($sesion),
                'descontar_stock',
                'motos/' . $id,
                'fallido',
                'stock insuficiente para ' . $cantidad
            );

            throw new ErrorHttp(
                sprintf('Stock insuficiente. Disponible: %d.', (int) $moto['stock']),
                409
            );
        }

        $conexion->commit();
    } catch (ErrorHttp $e) {
        throw $e;
    } catch (Throwable $e) {
        $conexion->rollBack();

        throw $e;
    }

    registrarActividad(
        actorDeSesion($sesion),
        'descontar_stock',
        'motos/' . $id,
        'exitoso',
        'cantidad: ' . $cantidad
    );

    responder(buscarMoto($id));
}

function reponerStock(array $sesion, int $id): void
{
    $datos = leerJson();
    $cantidad = campoEntero($datos, 'cantidad', 'cantidad', 1, STOCK_MAXIMO);

    buscarMoto($id);

    $sentencia = conexion()->prepare(
        'UPDATE motos
         SET stock = stock + :cantidad,
             estado = CASE WHEN estado = \'Agotada\' THEN \'Disponible\' ELSE estado END
         WHERE id = :id'
    );

    $sentencia->execute([
        'cantidad' => $cantidad,
        'id' => $id,
    ]);

    registrarActividad(
        actorDeSesion($sesion),
        'reponer_stock',
        'motos/' . $id,
        'exitoso',
        'cantidad: ' . $cantidad
    );

    responder(buscarMoto($id));
}

/**
 * @return array<string, mixed>
 */
function buscarMoto(int $id): array
{
    $sentencia = conexion()->prepare(
        'SELECT id, marca, modelo, anio, cilindraje, precio, stock, estado FROM motos WHERE id = :id'
    );
    $sentencia->execute(['id' => $id]);
    $fila = $sentencia->fetch();

    if ($fila === false) {
        throw new ErrorHttp('La moto no existe.', 404);
    }

    return $fila;
}

/**
 * Estado solicitado en el cuerpo; por defecto "Disponible".
 *
 * @param array<string, mixed> $datos
 */
function estadoSolicitado(array $datos): string
{
    if (!array_key_exists('estado', $datos)) {
        return 'Disponible';
    }

    $estado = (string) $datos['estado'];

    if (!in_array($estado, ESTADOS_MOTO, true)) {
        throw new ErrorHttp('El estado debe ser Disponible, Agotada o Inactiva.', 400);
    }

    return $estado;
}

/**
 * "Inactiva" se respeta; los demás estados se derivan del stock.
 */
function estadoMoto(int $stock, string $solicitado): string
{
    if ($solicitado === 'Inactiva') {
        return 'Inactiva';
    }

    return $stock > 0 ? 'Disponible' : 'Agotada';
}

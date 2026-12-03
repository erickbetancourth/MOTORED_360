<?php
/**
 * MOTORED 360 – Operaciones SOAP de Ventas (RF04, RF05, RF06).
 *
 * registrarVenta crea la venta en estado Pendiente y valida cliente, moto y
 * stock. El descuento del inventario no ocurre aqui: el orquestador llama a
 * REST POST motos/{id}/descontar entre registrarVenta y confirmarVenta (SDD,
 * seccion 12). confirmarVenta solo cambia el estado; cancelarVenta es la
 * compensacion del flujo integrado.
 *
 * Una venta por moto, con cantidad. El precio_unitario se toma del catalogo.
 */

declare(strict_types=1);

function registrarVentaSoap(array $sesion, mixed $clienteId, mixed $motoId, mixed $cantidad): array
{
    $cliente = enteroSoap($clienteId, 'clienteId', 'cliente');
    $moto = enteroSoap($motoId, 'motoId', 'moto');
    $unidades = enteroSoap($cantidad, 'cantidad', 'cantidad');

    buscarClienteSoap($cliente);
    $filaMoto = buscarMotoSoap($moto);

    if ($filaMoto['estado'] === 'Inactiva') {
        registrarActividad(
            actorDeSesion($sesion),
            'registrar_venta',
            'ventas',
            'fallido',
            'moto inactiva: ' . $moto
        );

        throw new ErrorHttp('La moto está inactiva y no admite ventas.', 409);
    }

    if ((int) $filaMoto['stock'] < $unidades) {
        registrarActividad(
            actorDeSesion($sesion),
            'registrar_venta',
            'ventas',
            'fallido',
            'stock insuficiente para ' . $unidades
        );

        throw new ErrorHttp(
            sprintf('Stock insuficiente. Disponible: %d.', (int) $filaMoto['stock']),
            409
        );
    }

    $precio = (float) $filaMoto['precio'];
    $total = round($precio * $unidades, 2);

    $sentencia = conexion()->prepare(
        'INSERT INTO ventas (cliente_id, moto_id, cantidad, precio_unitario, total, estado, usuario_id)
         VALUES (:cliente_id, :moto_id, :cantidad, :precio_unitario, :total, \'Pendiente\', :usuario_id)'
    );

    $sentencia->execute([
        'cliente_id' => $cliente,
        'moto_id' => $moto,
        'cantidad' => $unidades,
        'precio_unitario' => $precio,
        'total' => $total,
        'usuario_id' => actorDeSesion($sesion),
    ]);

    $id = (int) conexion()->lastInsertId();

    registrarActividad(actorDeSesion($sesion), 'registrar_venta', 'ventas', 'exitoso', 'id: ' . $id);

    return ventaSoap(buscarVentaSoap($id));
}

function confirmarVentaSoap(array $sesion, mixed $ventaId): array
{
    $id = enteroSoap($ventaId, 'ventaId', 'venta');
    $venta = buscarVentaSoap($id);

    if ($venta['estado'] !== 'Pendiente') {
        registrarActividad(
            actorDeSesion($sesion),
            'confirmar_venta',
            'ventas/' . $id,
            'fallido',
            'estado: ' . $venta['estado']
        );

        throw new ErrorHttp('Solo se puede confirmar una venta Pendiente.', 409);
    }

    conexion()
        ->prepare('UPDATE ventas SET estado = \'Confirmada\' WHERE id = :id')
        ->execute(['id' => $id]);

    registrarActividad(actorDeSesion($sesion), 'confirmar_venta', 'ventas/' . $id, 'exitoso');

    return ventaSoap(buscarVentaSoap($id));
}

function cancelarVentaSoap(array $sesion, mixed $ventaId): array
{
    $id = enteroSoap($ventaId, 'ventaId', 'venta');
    $venta = buscarVentaSoap($id);

    if ($venta['estado'] !== 'Pendiente') {
        registrarActividad(
            actorDeSesion($sesion),
            'cancelar_venta',
            'ventas/' . $id,
            'fallido',
            'estado: ' . $venta['estado']
        );

        throw new ErrorHttp('Solo se puede cancelar una venta Pendiente.', 409);
    }

    conexion()
        ->prepare('UPDATE ventas SET estado = \'Cancelada\' WHERE id = :id')
        ->execute(['id' => $id]);

    registrarActividad(actorDeSesion($sesion), 'cancelar_venta', 'ventas/' . $id, 'exitoso');

    return ventaSoap(buscarVentaSoap($id));
}

function consultarVentaSoap(array $sesion, mixed $ventaId): array
{
    return ventaSoap(buscarVentaSoap(enteroSoap($ventaId, 'ventaId', 'venta')));
}

function listarVentasSoap(array $sesion): array
{
    $filas = conexion()
        ->query(
            'SELECT id, cliente_id, moto_id, cantidad, precio_unitario, total, estado, fecha
             FROM ventas
             ORDER BY fecha DESC, id DESC'
        )
        ->fetchAll();

    return ['venta' => array_map('ventaSoap', $filas)];
}

/**
 * @return array<string, mixed>
 */
function buscarVentaSoap(int $id): array
{
    $sentencia = conexion()->prepare(
        'SELECT id, cliente_id, moto_id, cantidad, precio_unitario, total, estado, fecha
         FROM ventas WHERE id = :id'
    );
    $sentencia->execute(['id' => $id]);
    $fila = $sentencia->fetch();

    if ($fila === false) {
        throw new ErrorHttp('La venta no existe.', 404);
    }

    return $fila;
}

/**
 * @return array<string, mixed>
 */
function buscarClienteSoap(int $id): array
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
 * Fila de ventas al tipo tns:Venta del WSDL.
 *
 * @param array<string, mixed> $fila
 * @return array<string, mixed>
 */
function ventaSoap(array $fila): array
{
    return [
        'id' => (int) $fila['id'],
        'clienteId' => (int) $fila['cliente_id'],
        'motoId' => (int) $fila['moto_id'],
        'cantidad' => (int) $fila['cantidad'],
        'precioUnitario' => (string) $fila['precio_unitario'],
        'total' => (string) $fila['total'],
        'estado' => (string) $fila['estado'],
        'fecha' => fechaSoap((string) $fila['fecha']),
    ];
}

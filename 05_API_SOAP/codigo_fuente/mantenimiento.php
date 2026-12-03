<?php
/**
 * MOTORED 360 – Operaciones SOAP de Mantenimiento (RF07, RF08).
 *
 * Aplica a cualquier moto del catalogo, vendida o no. Sin reglas de agenda,
 * costos ni repuestos. registrarCita crea la cita en estado Programada y
 * actualizarEstadoCita permite Programada, Finalizada o Cancelada.
 */

declare(strict_types=1);

const ESTADOS_CITA = ['Programada', 'Finalizada', 'Cancelada'];

function registrarCitaSoap(
    array $sesion,
    mixed $motoId,
    mixed $tipoServicio,
    mixed $fechaCita,
    mixed $observaciones
): array {
    $moto = enteroSoap($motoId, 'motoId', 'moto');

    buscarMotoSoap($moto);

    $tipo = campoTexto(['tipoServicio' => $tipoServicio], 'tipoServicio', 'tipo de servicio', 3, 100);
    $fecha = fechaEntradaSoap($fechaCita);
    $nota = trim((string) $observaciones);

    if (strlen($nota) > 500) {
        throw new ErrorHttp('Las observaciones no pueden superar 500 caracteres.', 400);
    }

    $sentencia = conexion()->prepare(
        'INSERT INTO mantenimientos (moto_id, tipo_servicio, fecha_cita, estado, observaciones, usuario_id)
         VALUES (:moto_id, :tipo_servicio, :fecha_cita, \'Programada\', :observaciones, :usuario_id)'
    );

    $sentencia->execute([
        'moto_id' => $moto,
        'tipo_servicio' => $tipo,
        'fecha_cita' => $fecha,
        'observaciones' => $nota === '' ? null : $nota,
        'usuario_id' => actorDeSesion($sesion),
    ]);

    $id = (int) conexion()->lastInsertId();

    registrarActividad(actorDeSesion($sesion), 'registrar_cita', 'mantenimientos', 'exitoso', 'id: ' . $id);

    return citaSoap(buscarCitaSoap($id));
}

function actualizarEstadoCitaSoap(array $sesion, mixed $citaId, mixed $estado): array
{
    $id = enteroSoap($citaId, 'citaId', 'cita');
    $nuevo = trim((string) $estado);

    if (!in_array($nuevo, ESTADOS_CITA, true)) {
        throw new ErrorHttp('El estado debe ser Programada, Finalizada o Cancelada.', 400);
    }

    buscarCitaSoap($id);

    conexion()
        ->prepare('UPDATE mantenimientos SET estado = :estado WHERE id = :id')
        ->execute(['estado' => $nuevo, 'id' => $id]);

    registrarActividad(
        actorDeSesion($sesion),
        'actualizar_cita',
        'mantenimientos/' . $id,
        'exitoso',
        'estado: ' . $nuevo
    );

    return citaSoap(buscarCitaSoap($id));
}

function consultarHistorialMotoSoap(array $sesion, mixed $motoId): array
{
    $moto = enteroSoap($motoId, 'motoId', 'moto');

    buscarMotoSoap($moto);

    $sentencia = conexion()->prepare(
        'SELECT id, moto_id, tipo_servicio, fecha_cita, estado, observaciones, usuario_id
         FROM mantenimientos
         WHERE moto_id = :moto_id
         ORDER BY fecha_cita DESC, id DESC'
    );
    $sentencia->execute(['moto_id' => $moto]);

    return ['cita' => array_map('citaSoap', $sentencia->fetchAll())];
}

/**
 * @return array<string, mixed>
 */
function buscarCitaSoap(int $id): array
{
    $sentencia = conexion()->prepare(
        'SELECT id, moto_id, tipo_servicio, fecha_cita, estado, observaciones, usuario_id
         FROM mantenimientos WHERE id = :id'
    );
    $sentencia->execute(['id' => $id]);
    $fila = $sentencia->fetch();

    if ($fila === false) {
        throw new ErrorHttp('La cita no existe.', 404);
    }

    return $fila;
}

/**
 * Fila de mantenimientos al tipo tns:Cita del WSDL.
 *
 * @param array<string, mixed> $fila
 * @return array<string, mixed>
 */
function citaSoap(array $fila): array
{
    return [
        'id' => (int) $fila['id'],
        'motoId' => (int) $fila['moto_id'],
        'tipoServicio' => (string) $fila['tipo_servicio'],
        'fechaCita' => fechaSoap((string) $fila['fecha_cita']),
        'estado' => (string) $fila['estado'],
        'observaciones' => (string) ($fila['observaciones'] ?? ''),
        'usuarioId' => (int) $fila['usuario_id'],
    ];
}

/**
 * Valida la fecha recibida como xsd:dateTime y la devuelve en formato MariaDB.
 */
function fechaEntradaSoap(mixed $valor): string
{
    if ($valor instanceof DateTimeInterface) {
        return $valor->format('Y-m-d H:i:s');
    }

    $texto = trim((string) $valor);

    if ($texto === '') {
        throw new ErrorHttp('La fecha de la cita es obligatoria.', 400);
    }

    foreach (['Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s'] as $formato) {
        $fecha = DateTimeImmutable::createFromFormat($formato, $texto);

        if ($fecha === false) {
            continue;
        }

        // createFromFormat normaliza fechas imposibles (mes 13, dia 40); los
        // avisos permiten rechazarlas en vez de guardar otra fecha.
        $errores = DateTimeImmutable::getLastErrors();

        if ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0)) {
            continue;
        }

        return $fecha->format('Y-m-d H:i:s');
    }

    throw new ErrorHttp(
        'La fecha de la cita debe tener el formato AAAA-MM-DDTHH:MM:SS.',
        400
    );
}

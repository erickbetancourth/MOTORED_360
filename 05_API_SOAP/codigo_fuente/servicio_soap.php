<?php
/**
 * MOTORED 360 – Fachada SOAP.
 *
 * SoapServer expone los metodos publicos de ServicioSoap. Cada metodo delega en
 * la funcion del modulo correspondiente (ventas.php o mantenimiento.php) dentro
 * de ejecutarSoap(), que exige el rol del SDD y traduce ErrorHttp a SoapFault.
 *
 * Codigos de fallo: Client.Autenticacion, Client.Autorizacion,
 * Client.Validacion, Client.NoEncontrado y Server.Interno.
 */

declare(strict_types=1);

final class ServicioSoap
{
    public function registrarVenta(mixed $clienteId, mixed $motoId, mixed $cantidad): array
    {
        return ejecutarSoap(
            ['administrador', 'vendedor'],
            static fn (array $sesion): array => registrarVentaSoap($sesion, $clienteId, $motoId, $cantidad)
        );
    }

    public function confirmarVenta(mixed $ventaId): array
    {
        return ejecutarSoap(
            ['administrador', 'vendedor'],
            static fn (array $sesion): array => confirmarVentaSoap($sesion, $ventaId)
        );
    }

    public function cancelarVenta(mixed $ventaId): array
    {
        return ejecutarSoap(
            ['administrador', 'vendedor'],
            static fn (array $sesion): array => cancelarVentaSoap($sesion, $ventaId)
        );
    }

    public function consultarVenta(mixed $ventaId): array
    {
        return ejecutarSoap(
            ['administrador', 'vendedor'],
            static fn (array $sesion): array => consultarVentaSoap($sesion, $ventaId)
        );
    }

    public function listarVentas(): array
    {
        return ejecutarSoap(
            ['administrador', 'vendedor'],
            static fn (array $sesion): array => listarVentasSoap($sesion)
        );
    }

    public function registrarCita(mixed $motoId, mixed $tipoServicio, mixed $fechaCita, mixed $observaciones = ''): array
    {
        return ejecutarSoap(
            ['administrador', 'tecnico'],
            static fn (array $sesion): array => registrarCitaSoap($sesion, $motoId, $tipoServicio, $fechaCita, $observaciones)
        );
    }

    public function actualizarEstadoCita(mixed $citaId, mixed $estado): array
    {
        return ejecutarSoap(
            ['administrador', 'tecnico'],
            static fn (array $sesion): array => actualizarEstadoCitaSoap($sesion, $citaId, $estado)
        );
    }

    public function consultarHistorialMoto(mixed $motoId): array
    {
        return ejecutarSoap(
            ['administrador', 'tecnico'],
            static fn (array $sesion): array => consultarHistorialMotoSoap($sesion, $motoId)
        );
    }
}

/**
 * Ejecuta una operacion SOAP con autorizacion y traduccion de errores.
 *
 * @param list<string> $roles Roles que admite la operacion segun el SDD.
 * @param callable(array<string, mixed>): array<string, mixed> $operacion
 * @return array<string, mixed>
 */
function ejecutarSoap(array $roles, callable $operacion): array
{
    try {
        $sesion = exigirRol($roles);

        return $operacion($sesion);
    } catch (ErrorHttp $e) {
        throw faultSoap($e);
    } catch (Throwable $e) {
        error_log('MOTORED 360 – SOAP: ' . $e->getMessage());

        throw new SoapFault('Server.Interno', 'Error interno del servicio.');
    }
}

/**
 * Traduce el error controlado del nucleo al SoapFault que espera el contrato.
 */
function faultSoap(ErrorHttp $e): SoapFault
{
    $codigo = match ($e->codigoHttp()) {
        401 => 'Client.Autenticacion',
        403 => 'Client.Autorizacion',
        404 => 'Client.NoEncontrado',
        400, 409 => 'Client.Validacion',
        default => 'Server.Interno',
    };

    if ($codigo === 'Server.Interno') {
        error_log('MOTORED 360 – SOAP: ' . $e->getMessage());

        return new SoapFault('Server.Interno', 'Error interno del servicio.');
    }

    return new SoapFault($codigo, $e->getMessage());
}

/**
 * Valida un identificador o una cantidad entera positiva recibida por SOAP.
 */
function enteroSoap(mixed $valor, string $campo, string $etiqueta): int
{
    return campoEntero([$campo => $valor], $campo, $etiqueta, 1, 2147483647);
}

/**
 * Convierte una fecha de MariaDB (Y-m-d H:i:s) al formato xsd:dateTime.
 */
function fechaSoap(string $fecha): string
{
    return (new DateTimeImmutable($fecha))->format('Y-m-d\TH:i:s');
}

/**
 * Fila de motos o error 404 si no existe. El SOAP no reutiliza el modulo REST.
 *
 * @return array<string, mixed>
 */
function buscarMotoSoap(int $id): array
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

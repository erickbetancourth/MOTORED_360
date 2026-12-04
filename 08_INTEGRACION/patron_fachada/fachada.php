<?php
/**
 * MOTORED 360 – Fachada y orquestador del flujo de venta (RF12).
 *
 * La fachada es la interfaz única del cliente: recibe una petición, llama a
 * REST y a SOAP con el mismo JWT y consolida la respuesta. El orquestador
 * ejecuta los seis pasos de la sección 12 del SDD y compensa cuando fallan el
 * descuento de stock o la confirmación de la venta.
 */

declare(strict_types=1);

final class Fachada
{
    public function __construct(
        private ClienteRest $rest,
        private AdaptadorSoap $soap
    ) {
    }

    /**
     * Flujo completo de venta: seis pasos con compensación.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $sesion
     * @return array<string, mixed>
     */
    public function ventaCompleta(array $datos, array $sesion): array
    {
        $clienteId = campoEntero($datos, 'clienteId', 'cliente', 1, 2147483647);
        $motoId = campoEntero($datos, 'motoId', 'moto', 1, 2147483647);
        $cantidad = campoEntero($datos, 'cantidad', 'cantidad', 1, 2147483647);
        $actor = actorDeSesion($sesion);

        // 1. El cliente existe.
        $cliente = $this->rest->obtener('clientes/' . $clienteId);

        // 2. La moto existe, está disponible y hay stock.
        $disponibilidad = $this->rest->obtener('motos/' . $motoId . '/disponibilidad');

        if (($disponibilidad['disponible'] ?? false) !== true) {
            throw new ErrorHttp('La moto no está disponible para la venta.', 409);
        }

        if ((int) $disponibilidad['stock'] < $cantidad) {
            throw new ErrorHttp(
                sprintf('Stock insuficiente. Disponible: %d.', (int) $disponibilidad['stock']),
                409
            );
        }

        // 3. La venta nace Pendiente por SOAP.
        $venta = $this->soap->llamar('registrarVenta', [
            'clienteId' => $clienteId,
            'motoId' => $motoId,
            'cantidad' => $cantidad,
        ]);

        $ventaId = (int) ($venta['id'] ?? 0);

        // 4. Descuento atómico del stock por REST.
        try {
            $moto = $this->rest->enviar('motos/' . $motoId . '/descontar', ['cantidad' => $cantidad]);
        } catch (ErrorHttp $e) {
            $this->compensar($actor, $ventaId, $motoId, $cantidad, 'descuento', $e, false);

            throw $e;
        }

        // 5. Confirmación de la venta por SOAP.
        try {
            $venta = $this->soap->llamar('confirmarVenta', ['ventaId' => $ventaId]);
        } catch (ErrorHttp $e) {
            $this->compensar($actor, $ventaId, $motoId, $cantidad, 'confirmacion', $e, true);

            throw $e;
        }

        registrarActividad(
            $actor,
            'orquestar_venta',
            'ventas/' . $ventaId,
            'exitoso',
            'moto: ' . $motoId . ', cantidad: ' . $cantidad
        );

        // 6. Respuesta JSON consolidada.
        return [
            'venta' => $this->normalizarVenta($venta),
            'cliente' => [
                'id' => (int) ($cliente['id'] ?? $clienteId),
                'documento' => (string) ($cliente['documento'] ?? ''),
                'nombre' => (string) ($cliente['nombre'] ?? ''),
            ],
            'moto' => [
                'id' => (int) ($moto['id'] ?? $motoId),
                'marca' => (string) ($moto['marca'] ?? ''),
                'modelo' => (string) ($moto['modelo'] ?? ''),
                'stock' => (int) ($moto['stock'] ?? 0),
            ],
        ];
    }

    /**
     * Consulta una venta por SOAP.
     *
     * @return array<string, mixed>
     */
    public function verVenta(int $ventaId): array
    {
        return $this->normalizarVenta($this->soap->llamar('consultarVenta', ['ventaId' => $ventaId]));
    }

    /**
     * Historial de mantenimiento de una moto por SOAP.
     *
     * @return list<array<string, mixed>>
     */
    public function mantenimientosDeMoto(int $motoId): array
    {
        $resultado = $this->soap->llamar('consultarHistorialMoto', ['motoId' => $motoId]);
        $citas = $resultado['cita'] ?? [];

        if (!is_array($citas)) {
            return [];
        }

        // Una sola cita llega como objeto, no como lista.
        if (isset($citas['id'])) {
            return [$this->normalizarCita($citas)];
        }

        return array_map([$this, 'normalizarCita'], array_values($citas));
    }

    /**
     * Compensación del paso 4 (cancelar) o del paso 5 (reponer y cancelar).
     */
    private function compensar(
        int $actor,
        int $ventaId,
        int $motoId,
        int $cantidad,
        string $paso,
        ErrorHttp $error,
        bool $reponer
    ): void {
        $detalle = 'paso ' . $paso . ': ' . $error->getMessage();

        if ($reponer) {
            try {
                $this->rest->enviar('motos/' . $motoId . '/reponer', ['cantidad' => $cantidad]);
            } catch (ErrorHttp $e) {
                $detalle .= '; no se pudo reponer el stock: ' . $e->getMessage();
            }
        }

        try {
            $this->soap->llamar('cancelarVenta', ['ventaId' => $ventaId]);
        } catch (ErrorHttp $e) {
            $detalle .= '; no se pudo cancelar la venta: ' . $e->getMessage();
        }

        registrarActividad($actor, 'orquestar_venta', 'ventas/' . $ventaId, 'fallido', $detalle);
    }

    /**
     * @param array<string, mixed> $venta
     * @return array<string, mixed>
     */
    private function normalizarVenta(array $venta): array
    {
        return [
            'id' => (int) ($venta['id'] ?? 0),
            'clienteId' => (int) ($venta['clienteId'] ?? 0),
            'motoId' => (int) ($venta['motoId'] ?? 0),
            'cantidad' => (int) ($venta['cantidad'] ?? 0),
            'precioUnitario' => (string) ($venta['precioUnitario'] ?? ''),
            'total' => (string) ($venta['total'] ?? ''),
            'estado' => (string) ($venta['estado'] ?? ''),
            'fecha' => (string) ($venta['fecha'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $cita
     * @return array<string, mixed>
     */
    private function normalizarCita(array $cita): array
    {
        return [
            'id' => (int) ($cita['id'] ?? 0),
            'motoId' => (int) ($cita['motoId'] ?? 0),
            'tipoServicio' => (string) ($cita['tipoServicio'] ?? ''),
            'fechaCita' => (string) ($cita['fechaCita'] ?? ''),
            'estado' => (string) ($cita['estado'] ?? ''),
            'observaciones' => (string) ($cita['observaciones'] ?? ''),
            'usuarioId' => (int) ($cita['usuarioId'] ?? 0),
        ];
    }
}

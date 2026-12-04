<?php
/**
 * MOTORED 360 – Cliente de la API REST para la fachada.
 *
 * Reenvía el mismo JWT que llegó del cliente. Los errores de la API se
 * convierten en ErrorHttp con el mismo código y mensaje, de modo que la fachada
 * responda igual que el servicio de origen.
 */

declare(strict_types=1);

final class ClienteRest
{
    public function __construct(
        private string $base,
        private string $token
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(string $ruta): array
    {
        return $this->llamar('GET', $ruta, null);
    }

    /**
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public function enviar(string $ruta, array $datos): array
    {
        return $this->llamar('POST', $ruta, $datos);
    }

    /**
     * @param array<string, mixed>|null $datos
     * @return array<string, mixed>
     */
    private function llamar(string $metodo, string $ruta, ?array $datos): array
    {
        $cabeceras = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->token,
        ];
        $cuerpo = null;

        if ($datos !== null) {
            $cabeceras['Content-Type'] = 'application/json; charset=utf-8';
            $cuerpo = json_encode($datos, JSON_UNESCAPED_UNICODE);
        }

        $respuesta = peticionHttp(
            $metodo,
            $this->base . '/' . ltrim($ruta, '/'),
            $cabeceras,
            $cuerpo,
            'la API REST'
        );

        $codigo = $respuesta['codigo'] > 0 ? $respuesta['codigo'] : 500;
        $decodificado = json_decode($respuesta['cuerpo'], true);

        if ($codigo >= 400) {
            $mensaje = is_array($decodificado) && isset($decodificado['error'])
                ? (string) $decodificado['error']
                : 'Error de la API REST.';

            throw new ErrorHttp($mensaje, $codigo);
        }

        if (!is_array($decodificado)) {
            throw new ErrorHttp('La API REST devolvió una respuesta no válida.', 500);
        }

        return $decodificado;
    }
}

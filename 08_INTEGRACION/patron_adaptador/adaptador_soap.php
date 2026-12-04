<?php
/**
 * MOTORED 360 – Adaptador SOAP a JSON.
 *
 * Construye el sobre SOAP de cada operación, envía el mismo JWT del cliente y
 * convierte la respuesta XML en arreglos de PHP para que la fachada pueda
 * responder JSON. Los SoapFault se traducen a ErrorHttp con el código HTTP que
 * corresponde (SDD, sección 12).
 */

declare(strict_types=1);

final class AdaptadorSoap
{
    private const ESPACIO = 'http://motored360.local/soap';

    public function __construct(
        private string $url,
        private string $token
    ) {
    }

    /**
     * @param array<string, scalar> $parametros
     * @return array<string, mixed>
     */
    public function llamar(string $operacion, array $parametros = []): array
    {
        $respuesta = peticionHttp(
            'POST',
            $this->url,
            [
                'Content-Type' => 'text/xml; charset=utf-8',
                'SOAPAction' => '"' . self::ESPACIO . '/' . $operacion . '"',
                'Authorization' => 'Bearer ' . $this->token,
            ],
            $this->sobre($operacion, $parametros),
            'el servicio SOAP'
        );

        $xml = @simplexml_load_string($respuesta['cuerpo'], 'SimpleXMLElement', LIBXML_NONET);

        if ($xml === false) {
            throw new ErrorHttp('El servicio SOAP devolvió una respuesta no válida.', 500);
        }

        $fallos = $xml->xpath('//*[local-name()="Fault"]');

        if (is_array($fallos) && $fallos !== []) {
            $this->lanzarFallo($fallos[0]);
        }

        $retornos = $xml->xpath('//*[local-name()="return"]');

        if (!is_array($retornos) || $retornos === []) {
            throw new ErrorHttp('El servicio SOAP no devolvió datos.', 500);
        }

        $valor = $this->aValor($retornos[0]);

        // Una lista vacía (por ejemplo, historial sin citas) no tiene hijos.
        if (!is_array($valor)) {
            return ['valor' => $valor];
        }

        return $valor;
    }

    /**
     * @param array<string, scalar> $parametros
     */
    private function sobre(string $operacion, array $parametros): string
    {
        $partes = '';

        foreach ($parametros as $nombre => $valor) {
            $partes .= '<' . $nombre . '>'
                . htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                . '</' . $nombre . '>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"'
            . ' xmlns:tns="' . self::ESPACIO . '">'
            . '<soapenv:Body><tns:' . $operacion . '>' . $partes . '</tns:' . $operacion . '>'
            . '</soapenv:Body></soapenv:Envelope>';
    }

    private function lanzarFallo(SimpleXMLElement $fallo): never
    {
        $codigos = $fallo->xpath('./*[local-name()="faultcode"]');
        $mensajes = $fallo->xpath('./*[local-name()="faultstring"]');

        $codigo = is_array($codigos) && $codigos !== [] ? trim((string) $codigos[0]) : '';
        $mensaje = is_array($mensajes) && $mensajes !== [] ? trim((string) $mensajes[0]) : '';

        // Algunos motores devuelven el código con prefijo de espacio de nombres.
        if (str_contains($codigo, ':')) {
            $codigo = substr($codigo, (int) strrpos($codigo, ':') + 1);
        }

        $http = match ($codigo) {
            'Client.Autenticacion' => 401,
            'Client.Autorizacion' => 403,
            'Client.NoEncontrado' => 404,
            'Client.Validacion' => 409,
            default => 500,
        };

        throw new ErrorHttp($mensaje !== '' ? $mensaje : 'Error del servicio SOAP.', $http);
    }

    /**
     * Convierte un nodo XML en un escalar o un arreglo.
     *
     * Los hijos repetidos (venta, cita) se agrupan en listas.
     *
     * @return array<string, mixed>|string
     */
    private function aValor(SimpleXMLElement $nodo): array|string
    {
        $hijos = $nodo->children();

        if (count($hijos) === 0) {
            return trim((string) $nodo);
        }

        $resultado = [];

        foreach ($hijos as $hijo) {
            $nombre = $hijo->getName();
            $valor = $this->aValor($hijo);

            if (!array_key_exists($nombre, $resultado)) {
                $resultado[$nombre] = $valor;
            } elseif (!is_array($resultado[$nombre]) || !array_is_list($resultado[$nombre])) {
                $resultado[$nombre] = [$resultado[$nombre], $valor];
            } else {
                $resultado[$nombre][] = $valor;
            }
        }

        return $resultado;
    }
}

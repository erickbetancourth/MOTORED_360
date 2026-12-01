<?php
/**
 * MOTORED 360 – Error controlado con código HTTP.
 *
 * El núcleo lanza estas excepciones y cada punto de entrada las traduce:
 * la API a {"error": "..."} y el servicio SOAP a SoapFault (fase 5).
 */

declare(strict_types=1);

class ErrorHttp extends RuntimeException
{
    private int $codigoHttp;

    public function __construct(string $mensaje, int $codigoHttp)
    {
        parent::__construct($mensaje);
        $this->codigoHttp = $codigoHttp;
    }

    public function codigoHttp(): int
    {
        return $this->codigoHttp;
    }
}

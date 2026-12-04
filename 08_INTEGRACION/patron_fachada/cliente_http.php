<?php
/**
 * MOTORED 360 – Cliente HTTP de la integración.
 *
 * La fachada y el adaptador hablan con REST y SOAP por HTTP, como lo haría un
 * consumidor externo. Se usa file_get_contents con contexto de flujo para no
 * depender de la extensión cURL.
 */

declare(strict_types=1);

/**
 * URL pública del proyecto, sin la parte /integracion de la petición actual.
 *
 * Se calcula en tiempo de ejecución para no añadir otra clave a config.php.
 */
function urlBasePublica(): string
{
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $camino = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
    $posicion = strpos($camino, '/integracion');
    $prefijo = $posicion === false ? '' : substr($camino, 0, $posicion);

    return $esquema . '://' . $host . $prefijo;
}

/**
 * Ejecuta una petición HTTP y devuelve el código de estado y el cuerpo.
 *
 * @param array<string, string> $cabeceras
 * @return array{codigo: int, cuerpo: string}
 */
function peticionHttp(
    string $metodo,
    string $url,
    array $cabeceras = [],
    ?string $cuerpo = null,
    string $servicio = 'el servicio'
): array {
    $lineas = [];

    foreach ($cabeceras as $nombre => $valor) {
        $lineas[] = $nombre . ': ' . $valor;
    }

    $opciones = [
        'http' => [
            'method' => $metodo,
            'header' => implode("\r\n", $lineas),
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ];

    if ($cuerpo !== null) {
        $opciones['http']['content'] = $cuerpo;
    }

    $respuesta = @file_get_contents($url, false, stream_context_create($opciones));

    if ($respuesta === false) {
        throw new ErrorHttp('No se pudo contactar ' . $servicio . '.', 500);
    }

    $codigo = 0;

    foreach ($http_response_header ?? [] as $linea) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linea, $partes) === 1) {
            $codigo = (int) $partes[1];
        }
    }

    return ['codigo' => $codigo, 'cuerpo' => $respuesta];
}

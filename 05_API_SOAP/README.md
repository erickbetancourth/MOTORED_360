# 05 – Servicio SOAP

Servicio SOAP de MOTORED 360 con `SoapServer` de PHP y un único `servicio.wsdl`
escrito a mano (estilo rpc/literal). Cubre Ventas y Mantenimiento.
Base pública: `/motored360/soap/`.

## Estado

Fase 0: `codigo_fuente/servicio.php` es un punto de entrada provisional que responde
con el servicio y si llegó la cabecera `Authorization`. El WSDL y las operaciones
llegan en la fase 5.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `codigo_fuente/servicio.php` | Punto de entrada del servicio (fase 5: `new SoapServer("servicio.wsdl")`) |
| `servicio.wsdl` | Contrato del servicio, escrito a mano (fase 5) |
| `ejemplos_xml/` | Peticiones y respuestas SOAP de ejemplo (fase 5) |

## Convenciones

- El token JWT viaja en la cabecera HTTP `Authorization: Bearer <JWT>`.
- Los errores se devuelven con `SoapFault`: `Client.Autenticacion`, `Client.Autorizacion`,
  `Client.Validacion`, `Client.NoEncontrado`, `Server.Interno`.
- El servicio accede a la base de datos mediante el núcleo compartido; no llama a la API REST.
- Reutiliza `04_API_REST/codigo_fuente/nucleo/`; nunca al revés.

## Operaciones

Se documentan en la fase 5, cuando existan.

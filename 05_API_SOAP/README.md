# 05 – Servicio SOAP

Servicio SOAP de MOTORED 360 con `SoapServer` de PHP y un único `servicio.wsdl`
escrito a mano (estilo rpc/literal). Cubre Ventas y Mantenimiento.
Base pública: `/motored360/soap/`.

## Estado

Fase 5 cerrada con la versión `[0.5.0]`: las ocho operaciones de la sección 10
del SDD están construidas y probadas en Postman con XML crudo, y la cabecera
`Authorization` se verificó en Windows.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `servicio.wsdl` | Contrato escrito a mano: tipos, mensajes, portType, binding y servicio |
| `codigo_fuente/servicio.php` | Punto de entrada: `SoapServer` en modo WSDL |
| `codigo_fuente/servicio_soap.php` | Clase `ServicioSoap`, autorización y traducción a `SoapFault` |
| `codigo_fuente/ventas.php` | `registrarVenta`, `confirmarVenta`, `cancelarVenta`, `consultarVenta`, `listarVentas` |
| `codigo_fuente/mantenimiento.php` | `registrarCita`, `actualizarEstadoCita`, `consultarHistorialMoto` |
| `ejemplos_xml/` | Peticiones y respuestas SOAP de ejemplo |

## Endpoint y WSDL

| Recurso | URL |
| --- | --- |
| Endpoint SOAP (POST) | `http://localhost/motored360/soap/` |
| WSDL para Postman o `zeep` | `http://localhost/motored360/soap/?wsdl` |
| WSDL en el repositorio | `05_API_SOAP/servicio.wsdl` |

`zeep` también puede abrir el archivo local: `zeep.Client('05_API_SOAP/servicio.wsdl')`.

## Autenticación

El token JWT del login REST viaja en la cabecera HTTP:

```
Authorization: Bearer <token>
```

Los roles son los de la matriz del SDD (sección 11):

| Operación | Administrador | Vendedor | Técnico |
| --- | --- | --- | --- |
| `registrarVenta`, `confirmarVenta`, `cancelarVenta` | sí | sí | no |
| `consultarVenta`, `listarVentas` | sí | sí | no |
| `registrarCita`, `actualizarEstadoCita`, `consultarHistorialMoto` | sí | no | sí |

## Operaciones

| Operación | Parámetros | Respuesta | Descripción |
| --- | --- | --- | --- |
| `registrarVenta` | `clienteId`, `motoId`, `cantidad` | `Venta` | Valida cliente, moto y stock; crea la venta en estado Pendiente |
| `confirmarVenta` | `ventaId` | `Venta` | Pasa de Pendiente a Confirmada |
| `cancelarVenta` | `ventaId` | `Venta` | Pasa de Pendiente a Cancelada (compensación del orquestador) |
| `consultarVenta` | `ventaId` | `Venta` | Consulta una venta |
| `listarVentas` | — | `ListaVentas` | Lista las ventas de la más reciente a la más antigua |
| `registrarCita` | `motoId`, `tipoServicio`, `fechaCita`, `observaciones` | `Cita` | Crea una cita en estado Programada |
| `actualizarEstadoCita` | `citaId`, `estado` | `Cita` | Cambia a Programada, Finalizada o Cancelada |
| `consultarHistorialMoto` | `motoId` | `ListaCitas` | Mantenimientos de una moto |

### Tipos

`Venta`: `id`, `clienteId`, `motoId`, `cantidad`, `precioUnitario`, `total`,
`estado`, `fecha`. Las fechas viajan como `xsd:dateTime` (`AAAA-MM-DDTHH:MM:SS`).

`Cita`: `id`, `motoId`, `tipoServicio`, `fechaCita`, `estado`, `observaciones`,
`usuarioId`.

`ListaVentas` y `ListaCitas` contienen cero o más elementos `venta` y `cita`.

## Reglas de negocio

- `registrarVenta` toma `precio_unitario` del catálogo (no lo envía el cliente),
  valida que el cliente y la moto existan, que la moto no esté Inactiva y que
  haya stock suficiente. La venta queda en Pendiente.
- **El stock no se descuenta en `confirmarVenta`.** El flujo integrado del SDD
  (sección 12) llama a `POST motos/{id}/descontar` entre `registrarVenta` y
  `confirmarVenta`; descontar aquí lo haría dos veces.
- `confirmarVenta` y `cancelarVenta` solo aceptan ventas en estado Pendiente.
- `registrarCita` exige `fechaCita` con formato `AAAA-MM-DDTHH:MM:SS` y crea la
  cita en estado Programada. `observaciones` es opcional (máximo 500 caracteres).
- `actualizarEstadoCita` acepta Programada, Finalizada o Cancelada.
- Toda operación de escritura registra en `bitacora` con `registrarActividad()`.

## Cómo probar en Postman con XML crudo

1. Método `POST` a `http://localhost/motored360/soap/`.
2. Cabeceras:
   - `Content-Type: text/xml; charset=utf-8`
   - `Authorization: Bearer <token>`
   - `SOAPAction: "http://motored360.local/soap/registrarVenta"` (opcional en
     PHP, pero algunos clientes la exigen; use la operación que corresponda).
3. Body → `raw` → XML, sin espacios antes de `<?xml`.

Petición de ejemplo (`ejemplos_xml/registrar_venta.xml`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
                  xmlns:tns="http://motored360.local/soap">
  <soapenv:Header/>
  <soapenv:Body>
    <tns:registrarVenta>
      <clienteId>1</clienteId>
      <motoId>1</motoId>
      <cantidad>1</cantidad>
    </tns:registrarVenta>
  </soapenv:Body>
</soapenv:Envelope>
```

Respuesta correcta (`ejemplos_xml/registrar_venta_respuesta.xml`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"
                   xmlns:ns1="http://motored360.local/soap">
  <SOAP-ENV:Body>
    <ns1:registrarVentaResponse>
      <return>
        <id>1</id>
        <clienteId>1</clienteId>
        <motoId>1</motoId>
        <cantidad>1</cantidad>
        <precioUnitario>8900000.00</precioUnitario>
        <total>8900000.00</total>
        <estado>Pendiente</estado>
        <fecha>2026-12-03T10:30:00</fecha>
      </return>
    </ns1:registrarVentaResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

`listarVentas` no lleva parámetros: el cuerpo es `<tns:listarVentas/>` dentro de
`Body`. `consultarHistorialMoto` y `consultarVenta` solo llevan `motoId` y
`ventaId`, respectivamente.

## Errores (SoapFault)

| `faultcode` | Cuándo |
| --- | --- |
| `Client.Autenticacion` | Falta el token o es inválido o expiró |
| `Client.Autorizacion` | El rol no tiene permiso para la operación |
| `Client.Validacion` | Campo inválido o conflicto: stock insuficiente, moto inactiva, transición de estado no permitida, fecha mal formada |
| `Client.NoEncontrado` | La venta, la moto, el cliente o la cita no existen |
| `Server.Interno` | Error interno; el mensaje siempre es genérico |

Ejemplo (`ejemplos_xml/error_autenticacion.xml`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">
  <SOAP-ENV:Body>
    <SOAP-ENV:Fault>
      <faultcode>Client.Autenticacion</faultcode>
      <faultstring>Falta el token de autenticación.</faultstring>
    </SOAP-ENV:Fault>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

Postman muestra el `faultstring`; en las pruebas compare también el texto de
`faultcode`. El servicio nunca expone SQL ni trazas.

## Componentes del WSDL

- `<types>`: esquema con los tipos `Venta`, `Cita`, `ListaVentas` y `ListaCitas`.
- `<message>`: una parte por parámetro de entrada y una parte `return` de salida.
  Con `SoapServer` en modo WSDL, cada parte de entrada se convierte en un
  argumento del método PHP.
- `<portType>`: las ocho operaciones con su mensaje de entrada y salida.
- `<binding>`: `style="rpc"` y `use="literal"`, transporte HTTP y `soapAction`.
- `<service>`: publica el puerto en `http://localhost/motored360/soap/`.

## Notas para Windows / XAMPP

- `extension=soap` debe estar habilitada en `php.ini` (en XAMPP viene activa).
- Si Apache no entrega `Authorization` a PHP, el `.htaccess` raíz ya la reenvía
  con `E=HTTP_AUTHORIZATION`. Compruebe con `GET /motored360/api/` (responde
  `"autenticacion": "presente"`) antes de probar SOAP.
- `config.php` y `vendor/` deben existir en la máquina; sin `config.php` el
  servicio responde `Server.Interno`.

# Pruebas SOAP con XML crudo

Cada archivo de `peticiones/` es un `Envelope` SOAP listo para enviar con Postman o
`curl`. `resultados.md` muestra, para cada caso, el XML enviado y la respuesta real del
servicio.

## Cómo usarlas

1. Obtener un token con `POST /motored360/api/auth/login`.
2. En Postman, crear una petición `POST` a `http://localhost/motored360/soap/`.
3. Cabeceras:
   - `Content-Type: text/xml; charset=utf-8`
   - `Authorization: Bearer <token>`
4. Pegar el contenido del XML y enviar.

## Casos incluidos

| Archivo | Operación | Rol | Resultado |
| --- | --- | --- | --- |
| `01_registrarVenta.xml` | `registrarVenta` | administrador | Venta Pendiente |
| `02_confirmarVenta.xml` | `confirmarVenta` | administrador | Venta Confirmada |
| `03_cancelarVenta.xml` | `cancelarVenta` | administrador | `Client.Validacion` (ya confirmada) |
| `04_consultarVenta.xml` | `consultarVenta` | administrador | Venta Confirmada |
| `05_listarVentas.xml` | `listarVentas` | administrador | Listado de ventas |
| `06_registrarCita.xml` | `registrarCita` | técnico | Cita Programada |
| `07_actualizarEstadoCita.xml` | `actualizarEstadoCita` | técnico | Cita Finalizada |
| `08_consultarHistorialMoto.xml` | `consultarHistorialMoto` | técnico | Historial de la moto |
| `09_registrarVenta_sin_token.xml` | `registrarVenta` | sin token | `Client.Autenticacion` |
| `10_registrarVenta_tecnico.xml` | `registrarVenta` | técnico | `Client.Autorizacion` |
| `11_registrarVenta_cliente_inexistente.xml` | `registrarVenta` | administrador | `Client.NoEncontrado` |
| `12_registrarCita_fecha_invalida.xml` | `registrarCita` | técnico | `Client.Validacion` |

## Sobre los códigos HTTP

`SoapServer` responde **HTTP 500** cuando lanza un `SoapFault`, aunque el fallo sea de
negocio. Es el comportamiento normal del servidor y no un error del servicio. El código
real viaja en `faultcode`: `Client.Autenticacion`, `Client.Autorizacion`,
`Client.NoEncontrado`, `Client.Validacion` o `Server.Interno`.

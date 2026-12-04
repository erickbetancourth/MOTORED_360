# Pruebas SOAP con XML crudo

Peticiones ejecutadas contra el servicio real el 4 de diciembre de 2026.
Cada caso muestra el XML enviado y la respuesta del `SoapServer`.
Los `SoapFault` responden HTTP 500 por diseño; el código de negocio viaja en
`faultcode` (`Client.Autenticacion`, `Client.Autorizacion`, `Client.NoEncontrado`,
`Client.Validacion`, `Server.Interno`).

| # | Caso | Esperado | Obtenido | Estado |
| --- | --- | --- | --- | --- |
| 1 | Registrar venta | HTTP 200 y estado Pendiente | HTTP 200 | Conforme |
| 2 | Confirmar venta | HTTP 200 y estado Confirmada | HTTP 200 | Conforme |
| 3 | Cancelar una venta ya confirmada | HTTP 500 y Client.Validacion | HTTP 500 | Conforme |
| 4 | Consultar venta | HTTP 200 con la venta | HTTP 200 | Conforme |
| 5 | Listar ventas | HTTP 200 con el listado | HTTP 200 | Conforme |
| 6 | Registrar cita | HTTP 200 y estado Programada | HTTP 200 | Conforme |
| 7 | Actualizar estado de la cita | HTTP 200 y estado Finalizada | HTTP 200 | Conforme |
| 8 | Consultar historial de la moto | HTTP 200 con el historial | HTTP 200 | Conforme |
| 9 | Registrar venta sin token | HTTP 500 y Client.Autenticacion | HTTP 500 | Conforme |
| 10 | Registrar venta como técnico | HTTP 500 y Client.Autorizacion | HTTP 500 | Conforme |
| 11 | Registrar venta con cliente inexistente | HTTP 500 y Client.NoEncontrado | HTTP 500 | Conforme |
| 12 | Registrar cita con fecha inválida | HTTP 500 y Client.Validacion | HTTP 500 | Conforme |

## 1. Registrar venta

Archivo: `peticiones/01_registrarVenta.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarVenta>      <clienteId>1</clienteId>
      <motoId>1</motoId>
      <cantidad>1</cantidad>
    </tns:registrarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:registrarVentaResponse><return><id>1</id><clienteId>1</clienteId><motoId>1</motoId><cantidad>1</cantidad><precioUnitario>8900000.00</precioUnitario><total>8900000.00</total><estado>Pendiente</estado><fecha>2026-12-04T17:57:09</fecha></return></ns1:registrarVentaResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 2. Confirmar venta

Archivo: `peticiones/02_confirmarVenta.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:confirmarVenta>      <ventaId>1</ventaId>
    </tns:confirmarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:confirmarVentaResponse><return><id>1</id><clienteId>1</clienteId><motoId>1</motoId><cantidad>1</cantidad><precioUnitario>8900000.00</precioUnitario><total>8900000.00</total><estado>Confirmada</estado><fecha>2026-12-04T17:57:09</fecha></return></ns1:confirmarVentaResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 3. Cancelar una venta ya confirmada

Archivo: `peticiones/03_cancelarVenta.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:cancelarVenta>      <ventaId>1</ventaId>
    </tns:cancelarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Validacion</faultcode><faultstring>Solo se puede cancelar una venta Pendiente.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 4. Consultar venta

Archivo: `peticiones/04_consultarVenta.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:consultarVenta>      <ventaId>1</ventaId>
    </tns:consultarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:consultarVentaResponse><return><id>1</id><clienteId>1</clienteId><motoId>1</motoId><cantidad>1</cantidad><precioUnitario>8900000.00</precioUnitario><total>8900000.00</total><estado>Confirmada</estado><fecha>2026-12-04T17:57:09</fecha></return></ns1:consultarVentaResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 5. Listar ventas

Archivo: `peticiones/05_listarVentas.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:listarVentas>    </tns:listarVentas>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:listarVentasResponse><return><venta><id>1</id><clienteId>1</clienteId><motoId>1</motoId><cantidad>1</cantidad><precioUnitario>8900000.00</precioUnitario><total>8900000.00</total><estado>Confirmada</estado><fecha>2026-12-04T17:57:09</fecha></venta></return></ns1:listarVentasResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 6. Registrar cita

Archivo: `peticiones/06_registrarCita.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarCita>      <motoId>1</motoId>
      <tipoServicio>Cambio de aceite</tipoServicio>
      <fechaCita>2026-12-10T09:00:00</fechaCita>
      <observaciones>Cita de prueba</observaciones>
    </tns:registrarCita>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:registrarCitaResponse><return><id>1</id><motoId>1</motoId><tipoServicio>Cambio de aceite</tipoServicio><fechaCita>2026-12-10T09:00:00</fechaCita><estado>Programada</estado><observaciones>Cita de prueba</observaciones><usuarioId>3</usuarioId></return></ns1:registrarCitaResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 7. Actualizar estado de la cita

Archivo: `peticiones/07_actualizarEstadoCita.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:actualizarEstadoCita>      <citaId>1</citaId>
      <estado>Finalizada</estado>
    </tns:actualizarEstadoCita>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:actualizarEstadoCitaResponse><return><id>1</id><motoId>1</motoId><tipoServicio>Cambio de aceite</tipoServicio><fechaCita>2026-12-10T09:00:00</fechaCita><estado>Finalizada</estado><observaciones>Cita de prueba</observaciones><usuarioId>3</usuarioId></return></ns1:actualizarEstadoCitaResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 8. Consultar historial de la moto

Archivo: `peticiones/08_consultarHistorialMoto.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:consultarHistorialMoto>      <motoId>1</motoId>
    </tns:consultarHistorialMoto>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 200**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="http://motored360.local/soap"><SOAP-ENV:Body><ns1:consultarHistorialMotoResponse><return><cita><id>1</id><motoId>1</motoId><tipoServicio>Cambio de aceite</tipoServicio><fechaCita>2026-12-10T09:00:00</fechaCita><estado>Finalizada</estado><observaciones>Cita de prueba</observaciones><usuarioId>3</usuarioId></cita></return></ns1:consultarHistorialMotoResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 9. Registrar venta sin token

Archivo: `peticiones/09_registrarVenta_sin_token.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
(sin cabecera Authorization)

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarVenta>      <clienteId>1</clienteId>
      <motoId>1</motoId>
      <cantidad>1</cantidad>
    </tns:registrarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Autenticacion</faultcode><faultstring>Falta el token de autenticación.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 10. Registrar venta como técnico

Archivo: `peticiones/10_registrarVenta_tecnico.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarVenta>      <clienteId>1</clienteId>
      <motoId>1</motoId>
      <cantidad>1</cantidad>
    </tns:registrarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Autorizacion</faultcode><faultstring>No tiene permiso para esta operación.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 11. Registrar venta con cliente inexistente

Archivo: `peticiones/11_registrarVenta_cliente_inexistente.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarVenta>      <clienteId>9999</clienteId>
      <motoId>1</motoId>
      <cantidad>1</cantidad>
    </tns:registrarVenta>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.NoEncontrado</faultcode><faultstring>El cliente no existe.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
```

## 12. Registrar cita con fecha inválida

Archivo: `peticiones/12_registrarCita_fecha_invalida.xml`

```http
POST /soap/
Content-Type: text/xml; charset=utf-8
Authorization: Bearer <token de la sesión>

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap">  <soapenv:Body>    <tns:registrarCita>      <motoId>1</motoId>
      <tipoServicio>Alineación</tipoServicio>
      <fechaCita>2026-13-40T99:99:99</fechaCita>
      <observaciones></observaciones>
    </tns:registrarCita>  </soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Validacion</faultcode><faultstring>La fecha de la cita debe tener el formato AAAA-MM-DDTHH:MM:SS.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
```


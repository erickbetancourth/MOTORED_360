# Evidencias de autorización

Cada servicio vuelve a validar el token y el rol. Los casos usan el token real
de cada rol y muestran el 403 o el `SoapFault` de autorización.

## REST
### Crear moto como vendedor (REST)

```http
POST /api/motos
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: application/json

{"marca":"AKT","modelo":"NKD 125","anio":2023,"cilindraje":125,"precio":5000000,"stock":1}
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```

### Eliminar cliente como vendedor (REST)

```http
DELETE /api/clientes/1
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```

### Listar usuarios como técnico (REST)

```http
GET /api/usuarios
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```

### Eliminar usuario como vendedor (REST)

```http
DELETE /api/usuarios/1
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```

## SOAP

### registrarVenta como técnico (SOAP)

```http
POST /soap/
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: text/xml; charset=utf-8

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap"><soapenv:Body><tns:registrarVenta><clienteId>1</clienteId><motoId>1</motoId><cantidad>1</cantidad></tns:registrarVenta></soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Autorizacion</faultcode><faultstring>No tiene permiso para esta operación.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>

```

### registrarCita como vendedor (SOAP)

```http
POST /soap/
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: text/xml; charset=utf-8

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap"><soapenv:Body><tns:registrarCita><motoId>1</motoId><tipoServicio>Cambio de aceite</tipoServicio><fechaCita>2026-12-10T09:00:00</fechaCita><observaciones></observaciones></tns:registrarCita></soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Autorizacion</faultcode><faultstring>No tiene permiso para esta operación.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>

```

### consultarHistorialMoto como vendedor (SOAP)

```http
POST /soap/
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: text/xml; charset=utf-8

<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="http://motored360.local/soap"><soapenv:Body><tns:consultarHistorialMoto><motoId>1</motoId></tns:consultarHistorialMoto></soapenv:Body></soapenv:Envelope>
```

**Respuesta HTTP 500**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>Client.Autorizacion</faultcode><faultstring>No tiene permiso para esta operación.</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>

```

## Fachada

### Venta completa como técnico (fachada)

```http
POST /integracion/venta-completa
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: application/json

{"clienteId":1,"motoId":1,"cantidad":1}
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```

### Consultar venta como técnico (fachada)

```http
GET /integracion/ventas/1
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 403**

```json
{"error":"No tiene permiso para esta operación."}
```


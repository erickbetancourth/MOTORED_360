# Matriz de roles de REST y SOAP

La autorización se aplica en el servidor con `exigirRol([...])` del núcleo, tanto en
la API REST como en cada operación SOAP y en la fachada. El cliente nunca decide:
si el rol no está en la lista, el servicio responde 401 (sin token o token inválido)
o 403 (`SoapFault` `Client.Autorizacion` en SOAP).

## Matriz del SDD (sección 11)

| Recurso / operación | Administrador | Vendedor | Técnico |
| --- | --- | --- | --- |
| Usuarios (CRUD) | Sí | No | No |
| Motos (crear, actualizar, eliminar) | Sí | No | No |
| Motos (consultar y disponibilidad) | Sí | Sí | Sí |
| Clientes (crear y actualizar) | Sí | Sí | No |
| Clientes (consultar e historial) | Sí | Sí | Sí |
| Clientes (eliminar) | Sí | No | No |
| Ventas (registrar, confirmar, cancelar, consultar) | Sí | Sí | No |
| Mantenimiento (crear, leer, actualizar) | Sí | No | Sí |
| Bitácora (consultar) | Sí | No | No |
| Fachada `POST venta-completa` | Sí | Sí | No |
| Fachada `GET ventas/{id}` | Sí | Sí | No |
| Fachada `GET motos/{id}/mantenimientos` | Sí | No | Sí |

## Dónde se aplica en el código

| Servicio | Archivo | Comprobación |
| --- | --- | --- |
| REST | `04_API_REST/codigo_fuente/index.php` | `exigirRol([...])` por ruta y método |
| SOAP | `05_API_SOAP/codigo_fuente/servicio_soap.php` | `ejecutarSoap($roles, ...)` por operación |
| Fachada | `08_INTEGRACION/orquestacion/index.php` | `exigirRol([...])` antes de orquestar |
| Núcleo | `04_API_REST/codigo_fuente/nucleo/autorizacion.php` | Valida el JWT y compara el rol |

## Comportamiento observado

| Caso | Servicio | Resultado |
| --- | --- | --- |
| Sin cabecera `Authorization` | REST | HTTP 401 `{"error": "Falta el token de autenticación."}` |
| Token expirado, manipulado o firmado con otra clave | REST | HTTP 401 |
| Vendedor creando una moto | REST | HTTP 403 |
| Vendedor eliminando un cliente | REST | HTTP 403 |
| Técnico listando usuarios | REST | HTTP 403 |
| Técnico registrando una venta | SOAP | HTTP 500, `Client.Autorizacion` |
| Vendedor registrando una cita | SOAP | HTTP 500, `Client.Autorizacion` |
| Vendedor consultando el historial de una moto | SOAP | HTTP 500, `Client.Autorizacion` |
| Técnico ejecutando la venta completa | Fachada | HTTP 403 |

Las trazas completas de cada caso están en `07_SEGURIDAD/autenticacion/evidencias.md`
y `07_SEGURIDAD/autorizacion/evidencias.md`. La matriz de pruebas consolidada, con
el rol de cada caso, está en `09_PRUEBAS/matriz_pruebas.xlsx` (hoja «Matriz de roles»).

> La fachada no emite tokens nuevos: reenvía el mismo JWT y cada servicio de destino
> vuelve a validar el rol (SDD §19, supuesto 12).

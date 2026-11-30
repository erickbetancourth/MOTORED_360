# 06 – Aplicación cliente

Cliente de consola en Python que consume la API REST, el servicio SOAP (con `zeep`)
y la fachada de integración. Es el tercer lenguaje del sistema: demuestra interoperabilidad.

## Estado

Fase 0: solo estructura de carpetas. El cliente se construye en la fase 7.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `codigo_fuente/` | Menú de consola y llamadas a REST, SOAP y fachada (fase 7) |
| `configuracion/` | URL base de los servicios y configuración local del cliente (fase 7) |

## Dependencias

- `requests` para REST y para la fachada.
- `zeep` para SOAP.

## Uso

Se documenta en la fase 7, cuando el cliente exista.

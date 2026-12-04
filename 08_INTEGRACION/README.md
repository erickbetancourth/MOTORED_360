# 08 – Integración

Fachada, adaptador SOAP a JSON y orquestador del flujo de venta (fase 6).
Base pública: `/motored360/integracion/`.

## Estado

Fase 6: la fachada expone `POST venta-completa`, `GET ventas/{id}` y
`GET motos/{id}/mantenimientos`, con el adaptador y las compensaciones de los
pasos 4 y 5. Falta la confirmación del tester en Postman y Windows (F6-04).

## Rutas

| Método y ruta | Función | Roles |
| --- | --- | --- |
| `POST venta-completa` | Ejecuta el flujo de venta de seis pasos y devuelve la respuesta consolidada | administrador, vendedor |
| `GET ventas/{id}` | Consulta una venta por SOAP y la devuelve en JSON | administrador, vendedor |
| `GET motos/{id}/mantenimientos` | Historial de citas de una moto por SOAP | administrador, técnico |

Cuerpo de `POST venta-completa`:

```json
{ "clienteId": 1, "motoId": 1, "cantidad": 2 }
```

Respuesta `201`:

```json
{
  "venta": {
    "id": 1,
    "clienteId": 1,
    "motoId": 1,
    "cantidad": 2,
    "precioUnitario": "8900000.00",
    "total": "17800000.00",
    "estado": "Confirmada",
    "fecha": "2026-12-04T09:15:00"
  },
  "cliente": { "id": 1, "documento": "1112345678", "nombre": "Laura Gómez Restrepo" },
  "moto": { "id": 1, "marca": "Yamaha", "modelo": "FZ 2.0", "stock": 3 }
}
```

Los errores conservan el formato `{"error": "mensaje"}` y el código del servicio
de origen: 400 validación, 401 sin token, 403 rol sin permiso, 404 no existe,
409 conflicto y 500 error interno.

## Token

La fachada no emite tokens: reenvía el mismo `Authorization: Bearer` del cliente
hacia REST y SOAP (SDD, sección 19, supuesto 12). Valida el token una vez para
conocer al actor que queda en la bitácora y cada servicio lo vuelve a validar.

## Flujo de venta (orquestación)

1. REST `GET clientes/{id}`: el cliente existe.
2. REST `GET motos/{id}/disponibilidad`: la moto existe, está Disponible y hay stock.
3. SOAP `registrarVenta`: la venta nace Pendiente.
4. REST `POST motos/{id}/descontar`: descuento atómico del stock.
5. SOAP `confirmarVenta`: la venta pasa a Confirmada.
6. Respuesta JSON consolidada.

### Compensaciones

| Falla en | Estado | Acción de la fachada |
| --- | --- | --- |
| Paso 1 o 2 | No hay venta | Devuelve el 404 o 409 del servicio |
| Paso 3 | No hay venta | Devuelve el error traducido del `SoapFault` |
| Paso 4 | Venta Pendiente, stock intacto | `cancelarVenta` y bitácora `orquestar_venta` fallida |
| Paso 5 | Stock descontado | `reponer`, `cancelarVenta` y bitácora fallida |

El detalle de la bitácora indica el paso (`paso descuento` o
`paso confirmacion`) y, si la compensación también falla, se añade el motivo
sin ocultar el error original.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `orquestacion/index.php` | Puerta de entrada, rutas y traducción de errores a JSON |
| `patron_fachada/fachada.php` | Fachada: los seis pasos, compensaciones y respuesta consolidada |
| `patron_fachada/cliente_rest.php` | Cliente de la API REST que reenvía el token |
| `patron_fachada/cliente_http.php` | Peticiones HTTP sin cURL y cálculo de la URL pública |
| `patron_adaptador/adaptador_soap.php` | Sobre SOAP, lectura del XML y traducción de `SoapFault` |
| `diagramas/` | Diagramas de orquestación y de coreografía |

## Cómo probar

1. Iniciar sesión en `POST /motored360/api/auth/login` y copiar el `token`.
2. En Postman, `POST http://localhost/motored360/integracion/venta-completa` con
   `Authorization: Bearer <token>` y el cuerpo JSON de arriba.
3. Repetir con un cliente, una moto o una cantidad inválidos para ver los
   errores 404, 409 y 400.
4. `GET /motored360/integracion/ventas/{id}` y
   `GET /motored360/integracion/motos/{id}/mantenimientos` con el mismo token.

Las pruebas de las compensaciones necesitan provocar el fallo del descuento o de
la confirmación; en el repositorio se validaron inyectando el fallo en una copia
de trabajo y comprobando el stock, el estado `Cancelada` y la bitácora.

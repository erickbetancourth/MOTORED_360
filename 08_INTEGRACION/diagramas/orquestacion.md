# Diagrama de orquestación

El orquestador vive dentro de la fachada. Ningún servicio conoce a los demás:
la fachada coordina REST y SOAP con el mismo JWT del cliente.

```mermaid
sequenceDiagram
    autonumber
    participant C as Cliente
    participant F as Fachada
    participant R as API REST
    participant S as Servicio SOAP

    C->>F: POST /integracion/venta-completa (JWT)
    F->>R: GET clientes/{id}
    R-->>F: 200 cliente
    F->>R: GET motos/{id}/disponibilidad
    R-->>F: 200 stock y estado

    alt Cliente o moto inválidos, sin stock
        F-->>C: 404 o 409
    else Datos válidos
        F->>S: registrarVenta(clienteId, motoId, cantidad)
        S-->>F: Venta Pendiente

        alt Falla el descuento
            F->>S: cancelarVenta(ventaId)
            F->>F: bitácora orquestar_venta fallida
            F-->>C: 409 del descuento
        else Descuento correcto
            F->>R: POST motos/{id}/descontar
            R-->>F: 200 stock actualizado

            alt Falla la confirmación
                F->>R: POST motos/{id}/reponer
                F->>S: cancelarVenta(ventaId)
                F->>F: bitácora orquestar_venta fallida
                F-->>C: 409 de la confirmación
            else Confirmación correcta
                F->>S: confirmarVenta(ventaId)
                S-->>F: Venta Confirmada
                F->>F: bitácora orquestar_venta exitosa
                F-->>C: 201 JSON consolidado
            end
        end
    end
```

## Pasos

| Paso | Servicio | Operación | Efecto |
| --- | --- | --- | --- |
| 1 | REST | `GET clientes/{id}` | Comprueba que el cliente existe |
| 2 | REST | `GET motos/{id}/disponibilidad` | Comprueba estado y stock |
| 3 | SOAP | `registrarVenta` | Crea la venta en Pendiente |
| 4 | REST | `POST motos/{id}/descontar` | Descuenta el stock de forma atómica |
| 5 | SOAP | `confirmarVenta` | Pasa la venta a Confirmada |
| 6 | — | — | Devuelve la respuesta consolidada |

# Diagrama de coreografía

Representación del comportamiento esperado **sin coordinador central**: cada
servicio reacciona a un evento de otro. No se implementa en este proyecto
(SDD, sección 12).

```mermaid
flowchart LR
    V["Ventas<br/>venta Confirmada"] -->|evento venta.confirmada| M["Mantenimiento<br/>registra cita inicial"]
    V -->|evento venta.confirmada| I["Inventario<br/>actualiza estado de la moto"]
    M -->|evento cita.programada| N["Notificaciones<br/>avisa al cliente"]
    I -->|evento stock.actualizado| C["Catálogo<br/>refresca disponibilidad"]
```

## Diferencia con la orquestación

| Aspecto | Orquestación (implementada) | Coreografía (solo diagrama) |
| --- | --- | --- |
| Quién coordina | La fachada, paso a paso | Nadie; cada servicio reacciona |
| Acoplamiento | La fachada conoce a REST y SOAP | Los servicios solo conocen eventos |
| Manejo de fallos | Compensaciones explícitas | Requiere bus de eventos y reintentos |
| Estado del proyecto | `08_INTEGRACION/orquestacion/` | Representación para el informe |

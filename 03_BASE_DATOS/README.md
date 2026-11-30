# 03 – Base de datos

Base `motored360` en MariaDB (XAMPP). InnoDB, `utf8mb4`. Una sola base compartida por la
API REST, el servicio SOAP y la fachada.

## Scripts

| Archivo | Contenido |
| --- | --- |
| `motored360.sql` | Base y seis tablas: `usuarios`, `motos`, `clientes`, `ventas`, `mantenimientos` y `bitacora` |
| `datos_prueba.sql` | Administrador, vendedor, técnico, seis motos y cinco clientes de ejemplo |

Ambos son idempotentes: se pueden volver a ejecutar sin borrar la base a mano.

## Importar

Desde la consola de XAMPP (ruta de `mysql.exe` según la instalación):

```
mysql -u root -p < motored360.sql
mysql -u root -p motored360 < datos_prueba.sql
```

O desde phpMyAdmin: pestaña **Importar**, primero `motored360.sql` y después
`datos_prueba.sql`.

## Credenciales de prueba

| Usuario | Contraseña | Rol |
| --- | --- | --- |
| `administrador` | `Admin123*` | administrador |
| `vendedor` | `Vendedor123*` | vendedor |
| `tecnico` | `Tecnico123*` | tecnico |

Los hashes están en bcrypt (`$2y$`), generados con `password_hash()` y verificables con
`password_verify()`. Son credenciales de laboratorio: no se usan fuera del entorno local.

## Restricciones que impone el esquema

| Regla | Dónde |
| --- | --- |
| `usuario` y `documento` únicos | `uq_usuarios_usuario`, `uq_clientes_documento` |
| `stock` nunca negativo | `chk_motos_stock` |
| "Disponible" exige stock mayor que 0 | `chk_motos_estado_stock` |
| Precio y año con rango válido | `chk_motos_precio`, `chk_motos_anio` |
| Una venta no puede quedar en cero | `chk_ventas_cantidad`, `chk_ventas_total` |
| No se borra una moto o un cliente con ventas | claves foráneas con `ON DELETE RESTRICT` |
| La bitácora sobrevive al borrado del usuario | `fk_bitacora_usuario` con `ON DELETE SET NULL` |

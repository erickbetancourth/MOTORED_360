# 04 – API REST

API REST de MOTORED 360 en PHP plano con PDO, sin framework y sin ORM.
Base pública: `/motored360/api/`.

## Estado

Fase 3 en curso: núcleo compartido y `POST auth/login` funcionando. Faltan el CRUD de
usuarios y las pruebas en Postman.

## Endpoints

| Método | Ruta | Roles | Descripción |
| --- | --- | --- | --- |
| `GET` | `api/` | público | Diagnóstico: servicio en estado `ok` y si llegó la cabecera `Authorization` |
| `POST` | `api/auth/login` | público | Inicia sesión y devuelve `token`, `expira_en`, `rol`, `usuario` y `nombre` |

Ejemplo de login:

```
POST /motored360/api/auth/login
Content-Type: application/json

{"usuario": "administrador", "contrasena": "Admin123*"}
```

```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
  "expira_en": 1796137449,
  "rol": "administrador",
  "usuario": "administrador",
  "nombre": "Administrador del sistema"
}
```

Las rutas protegidas se llaman con la cabecera `Authorization: Bearer <token>`. Los
endpoints de usuarios se documentan al terminar la fase 3.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `codigo_fuente/index.php` | Puerta de entrada de la API (front controller) |
| `codigo_fuente/nucleo/` | Código compartido: PDO, JWT, `exigirRol()`, `registrarActividad()`, errores |
| `codigo_fuente/auth/` | Login y emisión del token (fase 3) |
| `codigo_fuente/usuarios/` | CRUD de usuarios (fase 3) |
| `codigo_fuente/motos/` | Inventario, disponibilidad, descontar y reponer (fase 4) |
| `codigo_fuente/clientes/` | Clientes e historial de compras (fase 4) |
| `documentacion/` | Contratos y notas del módulo |

## Convenciones

- Éxito: 200, 201 o 204. Error: `{"error": "mensaje"}` con el código HTTP correcto.
- Toda ruta protegida llama a `exigirRol([...])` según la matriz del SDD (sección 11).
- Solo consultas preparadas con PDO. Nunca concatenar entradas en SQL.
- La subruta solicitada llega en `$_GET['ruta']` (la define el `.htaccess` de la raíz).

## Endpoints

Se documentan en la fase 4, cuando existan.

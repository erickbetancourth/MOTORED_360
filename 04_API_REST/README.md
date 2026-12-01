# 04 – API REST

API REST de MOTORED 360 en PHP plano con PDO, sin framework y sin ORM.
Base pública: `/motored360/api/`.

## Estado

Fase 3 en curso: núcleo compartido, `POST auth/login` y CRUD de usuarios construidos.
Faltan las pruebas en Postman (F3-04.2) y el cierre de la fase.

## Endpoints

| Método | Ruta | Roles | Descripción |
| --- | --- | --- | --- |
| `GET` | `api/` | público | Diagnóstico: servicio en estado `ok` y si llegó la cabecera `Authorization` |
| `POST` | `api/auth/login` | público | Inicia sesión y devuelve `token`, `expira_en`, `rol`, `usuario` y `nombre` |
| `GET` | `api/usuarios` | administrador | Lista los usuarios; nunca incluye el hash de la contraseña |
| `GET` | `api/usuarios/{id}` | administrador | Consulta un usuario |
| `POST` | `api/usuarios` | administrador | Crea un usuario y responde 201 |
| `PUT` | `api/usuarios/{id}` | administrador | Actualiza solo los campos enviados |
| `DELETE` | `api/usuarios/{id}` | administrador | Elimina un usuario y responde 204 |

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

Las rutas protegidas se llaman con la cabecera `Authorization: Bearer <token>`.

Ejemplo de creación de usuario:

```
POST /motored360/api/usuarios
Authorization: Bearer <token de administrador>
Content-Type: application/json

{"usuario": "jperez", "nombre": "Juan Pérez", "contrasena": "Clave123*", "rol": "vendedor"}
```

```json
{
  "id": 4,
  "usuario": "jperez",
  "nombre": "Juan Pérez",
  "rol": "vendedor",
  "activo": 1
}
```

`PUT` acepta los mismos campos, todos opcionales, y responde con el usuario actualizado.
`activo` se envía como `true`/`false` (por defecto `true` al crear).

## Errores

| Código | Cuándo |
| --- | --- |
| 400 | Cuerpo inválido, campo faltante o fuera de rango, rol desconocido, método no permitido en una ruta existente |
| 401 | Falta el token, el token es inválido o expiró, o las credenciales del login no coinciden |
| 403 | El token es válido pero el rol no tiene permiso, o el usuario está inactivo |
| 404 | La ruta o el usuario no existen |
| 409 | El nombre de usuario se repite, el usuario tiene ventas o mantenimientos, o intenta borrarse a sí mismo |
| 500 | Error interno; nunca expone SQL, trazas ni credenciales |

Los mensajes de validación del CRUD son genéricos: no distinguen si el usuario existe
cuando la petición no trae token. La comprobación de rol ocurre antes de buscar el registro.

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

# 04 – API REST

API REST de MOTORED 360 en PHP plano con PDO, sin framework y sin ORM.
Base pública: `/motored360/api/`.

## Estado

Fase 3 cerrada con `[0.3.0]`. Fase 4 en curso: motos y clientes construidos; faltan las
pruebas en Postman (F4-04.2) y el cierre de la fase.

"Todos" significa cualquier rol autenticado: administrador, vendedor o técnico.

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
| `GET` | `api/motos` | todos | Lista el catálogo por marca y modelo |
| `GET` | `api/motos/{id}` | todos | Consulta una moto |
| `GET` | `api/motos/{id}/disponibilidad` | todos | Devuelve `stock`, `estado` y `disponible` |
| `POST` | `api/motos` | administrador | Crea una moto y responde 201 |
| `PUT` | `api/motos/{id}` | administrador | Actualiza solo los campos enviados |
| `DELETE` | `api/motos/{id}` | administrador | Elimina; 409 si tiene ventas o mantenimientos |
| `POST` | `api/motos/{id}/descontar` | administrador, vendedor | Descuento atómico; 409 si el stock no alcanza |
| `POST` | `api/motos/{id}/reponer` | administrador, vendedor | Suma stock y reactiva las motos agotadas |
| `GET` | `api/clientes` | todos | Lista los clientes por nombre |
| `GET` | `api/clientes/{id}` | todos | Consulta un cliente |
| `GET` | `api/clientes/{id}/ventas` | administrador, vendedor | Historial de compras del cliente |
| `POST` | `api/clientes` | administrador, vendedor | Crea un cliente y responde 201 |
| `PUT` | `api/clientes/{id}` | administrador, vendedor | Actualiza solo los campos enviados |
| `DELETE` | `api/clientes/{id}` | administrador | Elimina; 409 si tiene ventas |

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

### Motos

El estado "Disponible"/"Agotada" se deriva del stock: con stock mayor que 0 la moto queda
Disponible y con 0 queda Agotada. "Inactiva" es el único estado que se fija a mano y sirve
para desactivar una referencia sin borrarla.

```
POST /motored360/api/motos
Authorization: Bearer <token de administrador>
Content-Type: application/json

{"marca": "Honda", "modelo": "XR 150", "anio": 2024, "cilindraje": 149, "precio": 7800000, "stock": 4}
```

Descuento y reposición de stock (cuerpo `{"cantidad": N}`):

```
POST /motored360/api/motos/7/descontar
POST /motored360/api/motos/7/reponer
```

Ambas responden la moto completa. `descontar` es un `UPDATE` condicionado por
`stock >= cantidad`: si no alcanza, o si la moto está Inactiva, responde 409. `reponer`
devuelve a "Disponible" una moto que estaba "Agotada".

### Clientes

```
POST /motored360/api/clientes
Authorization: Bearer <token de administrador o vendedor>
Content-Type: application/json

{"documento": "1020304050", "nombre": "Pedro Ramírez", "telefono": "3001112233", "correo": "pedro@ejemplo.com"}
```

El documento es único (409 si se repite) y el correo se valida con `filter_var`. El
historial `GET api/clientes/{id}/ventas` devuelve las ventas del cliente con la marca y el
modelo de la moto.

## Errores

| Código | Cuándo |
| --- | --- |
| 400 | Cuerpo inválido, campo faltante o fuera de rango, rol o estado desconocido, método no permitido en una ruta existente |
| 401 | Falta el token, el token es inválido o expiró, o las credenciales del login no coinciden |
| 403 | El token es válido pero el rol no tiene permiso, o el usuario está inactivo |
| 404 | La ruta, el usuario, la moto o el cliente no existen |
| 409 | Usuario o documento duplicado, registro con ventas o mantenimientos, stock insuficiente, o intento de borrar el propio usuario |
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

# Evidencias de pruebas de inyección

Entradas manipuladas contra el servicio real. Todas las consultas usan PDO con
prepares reales (`ATTR_EMULATE_PREPARES => false`), así que el texto se trata
como dato y nunca como SQL.

## Autenticación
### Usuario con comilla y OR lógico

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"' OR '1'='1","contrasena":"x"}
```

**Respuesta HTTP 401**

```json
{"error":"Credenciales inválidas."}
```

### Usuario con comentario SQL

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"administrador' --","contrasena":"x"}
```

**Respuesta HTTP 401**

```json
{"error":"Credenciales inválidas."}
```

### Contraseña con comilla

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"administrador","contrasena":"' OR '1'='1"}
```

**Respuesta HTTP 401**

```json
{"error":"Credenciales inválidas."}
```

## Identificadores y filtros

### Id con intento de unión

```http
GET /api/motos/1%20OR%201=1
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 404**

```json
{"error":"Ruta no encontrada."}
```

### Id con comilla

```http
GET /api/clientes/1%27
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 404**

```json
{"error":"Ruta no encontrada."}
```

### Id con punto y coma

```http
GET /api/motos/1;DROP%20TABLE%20motos
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 404**

```json
{"error":"Ruta no encontrada."}
```

## Campos de texto

### Marca con DROP TABLE

```http
POST /api/motos
Authorization: Bearer eyJ0eXAiOiJK...
Content-Type: application/json

{"marca":"'; DROP TABLE motos; --","modelo":"Prueba","anio":2024,"cilindraje":150,"precio":1000000,"stock":1}
```

**Respuesta HTTP 201**

```json
{"id":7,"marca":"'; DROP TABLE motos; --","modelo":"Prueba","anio":2024,"cilindraje":150,"precio":"1000000.00","stock":1,"estado":"Disponible"}
```

### Comprobación de la tabla tras el intento

```sql
SHOW TABLES FROM motored360 LIKE 'motos';
-- motos
SELECT COUNT(*) FROM motored360.motos;
-- 7 filas
```

La tabla sigue existiendo y el texto se guardó como dato. Se elimina el registro de prueba:

### Limpieza del registro de prueba

```http
DELETE /api/motos/7
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 204**

```json

```


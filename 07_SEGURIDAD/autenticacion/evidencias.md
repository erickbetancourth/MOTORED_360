# Evidencias de autenticación

Peticiones ejecutadas contra el servicio real el 4 de diciembre de 2026.
El token se muestra recortado a propósito: no se guardan credenciales ni tokens
completos en el repositorio.

## Casos correctos e incorrectos
### Login correcto (administrador)

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"administrador","contrasena":"Admin123*"}
```

**Respuesta HTTP 200**

```json
{"token":"<token recortado>","expira_en":1796428870,"rol":"administrador","usuario":"administrador","nombre":"Administrador del sistema"}
```

### Login con contraseña incorrecta

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"administrador","contrasena":"incorrecta"}
```

**Respuesta HTTP 401**

```json
{"error":"Credenciales inválidas."}
```

### Login con usuario inexistente

```http
POST /api/auth/login
(sin cabecera Authorization)
Content-Type: application/json

{"usuario":"noexiste","contrasena":"x"}
```

**Respuesta HTTP 401**

```json
{"error":"Credenciales inválidas."}
```

### Ruta protegida sin token

```http
GET /api/motos
(sin cabecera Authorization)
```

**Respuesta HTTP 401**

```json
{"error":"Falta el token de autenticación."}
```

### Ruta protegida con token manipulado

```http
GET /api/motos
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 401**

```json
{"error":"Token inválido."}
```

### Ruta protegida con cabecera mal formada

```http
GET /api/motos
Authorization: Bearer Bearer...
```

**Respuesta HTTP 401**

```json
{"error":"Token inválido."}
```

### Token expirado

```http
GET /api/motos
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 401**

```json
{"error":"El token expiró. Inicie sesión de nuevo."}
```

### Token firmado con otra clave

```http
GET /api/motos
Authorization: Bearer eyJ0eXAiOiJK...
```

**Respuesta HTTP 401**

```json
{"error":"Token inválido."}
```


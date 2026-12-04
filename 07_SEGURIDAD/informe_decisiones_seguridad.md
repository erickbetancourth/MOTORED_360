# Informe de decisiones de seguridad

Documento de cierre de la fase 8. Explica **qué** se decidió en seguridad, **por qué** y
**qué riesgo queda**. No repite el SDD: lo justifica y enlaza con las evidencias.

## 1. Alcance y criterio

MOTORED 360 es un proyecto académico que se ejecuta en un laboratorio local con XAMPP.
El SDD excluye explícitamente aplicación web, móvil, OAuth 2.0, Docker, ORM, OpenAPI,
rate limiting, facturación, impuestos y versionado de API. Por eso las decisiones buscan
**cubrir lo que el docente pide con la solución más simple**, sin añadir mecanismos que
el alcance no exige.

Las pruebas se hicieron **solo contra el entorno propio**, con datos de ejemplo y sin
información real de personas.

## 2. Decisiones, una por una

### 2.1 Autenticación con JWT HS256

- **Decisión:** `POST /api/auth/login` valida usuario y contraseña y devuelve un JWT
  firmado con HS256, con claims `sub`, `usuario`, `rol`, `iat` y `exp` (1 hora).
- **Por qué:** el SDD pide JWT con tres roles. HS256 es simétrico, simple y suficiente
  para un solo servidor; no hace falta repartir claves públicas.
- **Controles:** la clave vive en `config.php` (fuera del repositorio); la firma y la
  expiración se verifican en cada petición; no se acepta `alg=none`.
- **Evidencia:** `07_SEGURIDAD/autenticacion/evidencias.md` (login correcto, contraseña
  incorrecta, token expirado, token con otra clave, token manipulado).

### 2.2 Contraseñas con `password_hash`

- **Decisión:** nunca se guarda la contraseña en claro; se usa `password_hash()` con
  `PASSWORD_DEFAULT` y `password_verify()` para comprobarla.
- **Por qué:** es la función estándar de PHP, con sal automática y algoritmo actualizable.
  Escribir criptografía propia está prohibido por `AGENTS.md`.
- **Evidencia:** `04_API_REST/codigo_fuente/usuarios/usuarios.php`, `auth/login.php`.

### 2.3 Autorización centralizada con `exigirRol`

- **Decisión:** cada ruta REST y cada operación SOAP declara los roles admitidos y llama
  a `exigirRol([...])`. La fachada también valida antes de orquestar.
- **Por qué:** una sola función evita olvidos y mantiene la matriz del SDD en un sitio.
  El rol viaja en el JWT firmado; el cliente no puede cambiarlo.
- **Respuestas:** 401 sin token o token inválido; 403 con rol incorrecto; en SOAP,
  `Client.Autenticacion` y `Client.Autorizacion` con HTTP 500 (comportamiento de
  `SoapServer`).
- **Evidencia:** `07_SEGURIDAD/autorizacion/evidencias.md` y
  `07_SEGURIDAD/evidencias_pruebas/matriz_roles.md`.

### 2.4 Reenvío del token en la fachada

- **Decisión:** la fachada **no emite tokens nuevos**: reenvía el mismo `Authorization:
  Bearer` del cliente hacia REST y SOAP (SDD §19, supuesto 12, aprobado por el equipo).
- **Por qué:** mantiene la identidad del actor en la bitácora de todos los servicios y
  evita un mecanismo de tokens internos que el SDD no pide. Cada servicio de destino
  vuelve a validar el token, así que la fachada no es un punto único de confianza.
- **Riesgo:** si la fachada se viera comprometida, el token seguiría siendo válido hasta
  su expiración; se mitiga con la duración de 1 hora y con HTTPS en producción.

### 2.5 Consultas preparadas en todo acceso a datos

- **Decisión:** PDO con `prepare`/`execute` y `ATTR_EMULATE_PREPARES => false`.
- **Por qué:** separa el SQL de los datos y neutraliza la inyección. Las pocas llamadas a
  `query()` usan SQL constante, sin entradas del usuario.
- **Evidencia:** `07_SEGURIDAD/evidencias_pruebas/inyeccion.md` (comillas, `OR '1'='1'`,
  comentarios SQL, `DROP TABLE` en un campo y en un id; la tabla sigue intacta).

### 2.6 Manejo de errores sin filtrar información

- **Decisión:** `display_errors` apagado; REST responde `{"error": "mensaje"}` con el
  código HTTP correcto; SOAP usa `SoapFault` con un mensaje de negocio y un `faultcode`
  cerrado. Los errores inesperados se registran con `error_log` y al cliente se le da un
  mensaje genérico.
- **Por qué:** un mensaje con SQL, rutas o trazas facilita el trabajo del atacante.
- **Evidencia:** `04_API_REST/codigo_fuente/nucleo/arranque.php`, `errores.php`,
  `05_API_SOAP/codigo_fuente/servicio_soap.php`.

### 2.7 Bitácora de accesos y escrituras

- **Decisión:** `registrarActividad()` se llama en cada login (exitoso o fallido) y en
  cada operación de escritura, con actor, acción, recurso, resultado y detalle.
- **Por qué:** da trazabilidad y cubre el requisito de auditoría del SDD.
- **Evidencia:** `04_API_REST/codigo_fuente/nucleo/bitacora.php` y las llamadas en
  usuarios, motos, clientes, ventas, mantenimiento y fachada.

### 2.8 Stock atómico

- **Decisión:** el descuento es un `UPDATE` con la condición `stock >= cantidad`; si no
  afecta filas, se hace `rollBack` y se responde 409. El estado pasa a «Agotada» cuando
  el stock llega a 0 y «Disponible» exige stock mayor que 0.
- **Por qué:** evita sobreventa si dos peticiones descuentan a la vez.
- **Evidencia:** `04_API_REST/codigo_fuente/motos/motos.php`; pruebas de la colección
  (`descontar`, `reponer`).

### 2.9 Compensaciones de la orquestación

- **Decisión:** si falla el descuento (paso 4) se cancela la venta; si falla la
  confirmación (paso 5) se repone el stock y se cancela la venta. Todo queda en bitácora.
- **Por qué:** la venta y el inventario viven en servicios distintos (SOAP y REST) y no
  comparten transacción; la compensación mantiene la consistencia.
- **Evidencia:** `08_INTEGRACION/patron_fachada/fachada.php` y las pruebas de la fase 6.

### 2.10 Dependencia `firebase/php-jwt ^7.0`

- **Decisión:** fijar `^7.0` en lugar de `^6.x`.
- **Por qué:** la rama 6 está afectada por `CVE-2025-45769` y Composer 2.9 la bloquea.
  Se descartó silenciar el aviso con `config.audit.ignore` porque oculta el problema para
  todo el proyecto. La API usada es la misma en ambas ramas (SDD §19, supuesto 6).
- **Evidencia:** `composer.json`.

### 2.11 Secretos fuera del repositorio

- **Decisión:** `config.php` y `vendor/` están en `.gitignore`; se versiona
  `config.ejemplo.php` sin valores reales.
- **Por qué:** evita publicar la clave JWT y las credenciales de la base de datos.
- **Evidencia:** `.gitignore`, `config.ejemplo.php`.

### 2.12 CSRF y MITM: analizar, no implementar

- **Decisión:** se entrega un análisis escrito; no se implementan tokens CSRF ni TLS.
- **Por qué:** el SDD pide solo el análisis. La API usa JWT en cabecera y no cookies, así
  que CSRF no aplica; el laboratorio es local y HTTP, así que MITM se documenta como
  limitación y se resuelve con HTTPS en un despliegue real.
- **Evidencia:** `07_SEGURIDAD/analisis_csrf_mitm.md`.

## 3. Riesgos residuales aceptados

| Riesgo | Nivel residual | Motivo de la aceptación |
| --- | --- | --- |
| MITM en HTTP local | Medio | El laboratorio es local; HTTPS queda documentado para producción |
| Fuerza bruta en el login | Medio | Sin rate limiting por alcance del SDD |
| Denegación de servicio por volumen | Medio | Sin rate limiting por alcance del SDD |
| Robo de token en el cliente | Medio | Token solo en memoria; sin cliente web ni almacenamiento persistente |

La matriz completa, con probabilidad, impacto, mitigación y referencia, está en
`07_SEGURIDAD/matriz_riesgos.xlsx`.

## 4. Decisiones éticas

- Las pruebas se hicieron **solo contra el entorno propio**, con datos ficticios.
- No se usaron credenciales ni datos de terceros.
- Las evidencias **recortan los tokens** y no incluyen contraseñas completas.
- El uso de agentes de IA se declara en `README.md` y se justifica aquí y en las
  reflexiones individuales (RA4).
- Los riesgos que no se mitigaron se documentan en lugar de ocultarse.

## 5. Conclusión

El sistema cumple los controles que el SDD exige: autenticación con JWT, autorización por
rol en cada servicio, contraseñas con hash, consultas preparadas, errores sin fuga de
información, bitácora y stock atómico. Lo que queda fuera (HTTPS, rate limiting, tokens
CSRF) está fuera del alcance y se declara como riesgo residual con su mitigación futura.

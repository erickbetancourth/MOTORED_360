# Changelog
Formato: Keep a Changelog. Versiones: 0.<fase>.0 al cerrar cada fase.

## [Sin publicar]

### Añadido
- Fase 8: `09_PRUEBAS/coleccion_postman.json` con 40 peticiones de REST, SOAP en XML crudo y fachada, y tokens por rol.
- Fase 8: `09_PRUEBAS/matriz_pruebas.xlsx` con 55 casos (colección, autenticación, autorización e inyección), resumen y matriz de roles.
- Fase 8: `09_PRUEBAS/pruebas_soap/` con los 12 XML de las operaciones y `resultados.md` con las respuestas reales.
- Fase 8: `07_SEGURIDAD/matriz_riesgos.xlsx` con 17 riesgos, probabilidad, impacto, mitigación y riesgo residual.
- Fase 8: evidencias de autenticación, autorización e inyección generadas con peticiones reales y tokens recortados.
- Fase 8: `07_SEGURIDAD/evidencias_pruebas/matriz_roles.md`, `analisis_csrf_mitm.md`, `revision_codigo.md` e `informe_decisiones_seguridad.md`.
- Fase 8: README de `07_SEGURIDAD` y de `09_PRUEBAS`.
- Fase 8: revisión de código por módulo registrada en la bitácora individual.

## [0.7.0] - 2026-12-04
### Añadido
- Fase 7: cliente de consola en Python con menú de sesión, REST, SOAP (`zeep`) y fachada.
- Fase 7: `06_APLICACION_CLIENTE/configuracion/configuracion.json` y `requirements.txt` con `requests` y `zeep`.
- Fase 7: manejo legible de los errores HTTP y de los `SoapFault` (mensaje y código equivalente).

## [0.6.0] - 2026-12-04
### Añadido
- Fase 6: fachada en `/motored360/integracion/` con `POST venta-completa`, `GET ventas/{id}` y `GET motos/{id}/mantenimientos`.
- Fase 6: adaptador SOAP a JSON que traduce los `SoapFault` a `{"error": ...}` con el código HTTP correspondiente.
- Fase 6: orquestador del flujo de venta con las compensaciones de los pasos 4 y 5 y registro en bitácora.
- Fase 6: README de `08_INTEGRACION` y diagramas de orquestación y coreografía.

### Cambiado
- La fachada reenvía el mismo JWT del cliente hacia REST y SOAP, sin emitir tokens nuevos (SDD §19, supuesto 12).

## [0.5.0] - 2026-12-04
### Añadido
- Fase 5: `servicio.wsdl` rpc/literal escrito a mano con las ocho operaciones de Ventas y Mantenimiento.
- Fase 5: operaciones SOAP `registrarVenta`, `confirmarVenta`, `cancelarVenta`, `consultarVenta` y `listarVentas`.
- Fase 5: operaciones SOAP `registrarCita`, `actualizarEstadoCita` y `consultarHistorialMoto`.
- Fase 5: WSDL publicado en `GET /motored360/soap/?wsdl` y ejemplos XML en `05_API_SOAP/ejemplos_xml/`.

### Cambiado
- `confirmarVenta` solo cambia el estado: el descuento de stock lo hace REST `descontar` en el flujo integrado (SDD §8.5 y §19.10).

### Corregido
- El WSDL declara `elementFormDefault="unqualified"` para que las respuestas SOAP usen elementos sin prefijo, como los ejemplos del README.
- `registrarCita` rechaza fechas imposibles (mes 13, día 40) en lugar de dejar que `DateTimeImmutable` las normalice a otra fecha.

## [0.4.0] - 2026-12-03
### Añadido
- Fase 4: `GET/POST motos`, `GET/PUT/DELETE motos/{id}` y `GET motos/{id}/disponibilidad`.
- Fase 4: `POST motos/{id}/descontar` y `POST motos/{id}/reponer`, atómicos, con el estado derivado del stock.
- Fase 4: `GET/POST clientes`, `GET/PUT/DELETE clientes/{id}` y `GET clientes/{id}/ventas`.
- Fase 4: `nucleo/validacion.php` con `campoTexto`, `campoEntero` y `campoDecimal`.

### Cambiado
- Fase 3 cerrada con `[0.3.0]`; los endpoints de motos y clientes añaden la tabla de roles al README de la API.
- `esDuplicado`, `esClaveForanea` y `actorDeSesion` pasan al núcleo compartido.

### Corregido
- El descuento de stock marca la moto como "Agotada" en la misma transacción, porque el `CHECK` del esquema rechaza "Disponible" con stock 0.

## [0.3.0] - 2026-12-02
### Añadido
- Fase 3: núcleo compartido (`configuracion.php`, `bd.php`, `respuestas.php`, `jwt.php`, `autorizacion.php`, `bitacora.php`, `errores.php`, `arranque.php`).
- Fase 3: `POST auth/login` con `password_verify()`, bitácora de intentos y errores 400, 401 y 403.
- Fase 3: CRUD de usuarios en `api/usuarios` y `api/usuarios/{id}`, solo para administrador, con 409 en usuario duplicado y en registros asociados.
- Fase 3: enrutador del front controller con rutas, 404 en JSON y `responderSinContenido()` para los 204.

### Cambiado
- `.gitignore` ignora los archivos de bloqueo de LibreOffice (`.~lock.*#`).

### Seguridad
- Fase 3: `display_errors` apagado en el arranque; los errores internos solo van al log.
- Fase 3: el borrado del propio usuario devuelve 409 para no dejar el sistema sin administrador (SDD, sección 19).

## [0.2.0] - 2026-12-01
### Añadido
- Fase 2: `03_BASE_DATOS/motored360.sql` con las seis tablas, restricciones UNIQUE, FK y CHECK, e importación idempotente.
- Fase 2: `03_BASE_DATOS/datos_prueba.sql` con tres usuarios (hash bcrypt), seis motos y cinco clientes.
- Fase 2: `03_BASE_DATOS/README.md` con la importación y las credenciales de laboratorio.

### Cambiado
- Fase 1 diferida al final del proyecto por decisión del equipo; el orden queda registrado en el SDD, sección 19.

## [0.0.0] - 2026-11-30
### Añadido
- Fase 0: SDD v1.0 (`docs/SDD.md`), `AGENTS.md`, `TODO.md` y `CHANGELOG.md`.
- Fase 0: `.gitignore` completo (configuración, `vendor/`, editor, temporales y Python).
- Fase 0: `config.ejemplo.php` con las claves de base de datos y de JWT, sin valores reales.
- Fase 0: `composer.json` con `firebase/php-jwt`.
- Fase 0: `.htaccess` con `RewriteEngine`, las tres rutas (`api/`, `soap/`, `integracion/`) y el reenvío de `Authorization` a PHP.
- Fase 0: front controllers provisionales en `04_API_REST/codigo_fuente/index.php`, `05_API_SOAP/codigo_fuente/servicio.php` y `08_INTEGRACION/orquestacion/index.php`.
- Fase 0: READMEs de `04_API_REST`, `05_API_SOAP` y `06_APLICACION_CLIENTE`, y `README.md` inicial con requisitos, instalación, estructura y declaración de uso de IA.
- Fase 0: plantilla `10_BITACORA/seguimiento_equipo.xlsx` con las hojas de bitácora individual, bitácora grupal y actas.
- Fase 0: primeras entradas de la bitácora del equipo.

### Cambiado
- Fase 0: `firebase/php-jwt` pasa de `^6.10` a `^7.0` en lugar de silenciar el aviso `PKSA-y2cr-5h3j-g3ys` (`CVE-2025-45769`) con `config.audit.ignore`. Decisión registrada en el SDD, sección 19.
- Fase 0: `README.md` documenta las versiones verificadas (PHP 8.5.12 y Composer 2.11.3) y que el `composer.lock` no se versiona.

### Corregido
- Fase 0: `docs/SDD.md` recupera su nombre correcto (tenía un espacio antes de la extensión).

### Seguridad
- Fase 0: se descarta `config.audit.ignore`; la dependencia JWT se sube a una rama sin avisos.

<!-- Plantilla de cada entrada:
## [0.N.0] - AAAA-MM-DD
### Añadido | Cambiado | Corregido | Seguridad
- Descripción breve (Fase N, módulo, autor)
-->

# Changelog
Formato: Keep a Changelog. Versiones: 0.<fase>.0 al cerrar cada fase.

## [Sin publicar]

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

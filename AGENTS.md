# AGENTS.md – MOTORED 360

Instrucciones para agentes de IA (y para cualquier integrante) que trabajen en este repositorio.
Fuente de verdad técnica: `docs/SDD.md`.

## 1. Contexto

MOTORED 360 es una plataforma interoperable de servicios web (REST y SOAP) para la gestión comercial y posventa de motocicletas. Es el proyecto final integrador de Servicios Web (INTEP, semestre 6).

**Prevalencia ante conflictos:** 1) documento del docente, 2) respuestas al cuestionario de definición, 3) `docs/SDD.md`.

**Criterio general:** lo que el docente no exige se asume inexistente; ante un vacío, se elige lo que menos trabajo da.

## 2. Stack

| Componente | Tecnología |
|---|---|
| API REST | PHP plano con PDO (sin framework, sin ORM) |
| Servicio SOAP | PHP `SoapServer` con `servicio.wsdl` escrito a mano (rpc/literal) |
| Base de datos | MariaDB (XAMPP), una sola base compartida: `motored360` |
| Seguridad | JWT HS256 con `firebase/php-jwt` (Composer) |
| Cliente | Python en consola (`requests` para REST y fachada, `zeep` para SOAP) |
| Pruebas | Postman (SOAP como XML crudo), manuales |
| Entorno | XAMPP local; sin Docker |

Idioma de código, rutas, mensajes y documentos: **español**.

## 3. Arquitectura en una vista

- Un solo Apache con tres rutas: `/motored360/api/`, `/motored360/soap/`, `/motored360/integracion/`.
- `.htaccess` en la raíz reescribe esas rutas hacia las carpetas del repositorio y reenvía la cabecera `Authorization` a PHP.
- Código compartido en `04_API_REST/codigo_fuente/nucleo/` (PDO, JWT, `exigirRol`, `registrarActividad`, respuestas de error). SOAP e integración lo reutilizan; nunca al revés.
- REST: Usuarios, Motos, Clientes. SOAP: Ventas y Mantenimiento (un solo WSDL). Fachada: orquestador y adaptador.

## 4. Estructura del repositorio

```
MOTORED_360/
  AGENTS.md  CHANGELOG.md  TODO.md  README.md
  .gitignore  .htaccess  composer.json  config.ejemplo.php
  docs/SDD.md
  01_ANALISIS/  02_DISENO/  03_BASE_DATOS/  04_API_REST/  05_API_SOAP/
  06_APLICACION_CLIENTE/  07_SEGURIDAD/  08_INTEGRACION/  09_PRUEBAS/  10_BITACORA/
```

`config.php` y `vendor/` **nunca** se versionan.

## 5. Reglas obligatorias

1. **Fases.** Trabajar por fases (SDD, sección 14). Una fase solo puede depender de fases anteriores. Nunca implementar algo que necesite código, datos o documentos de una fase posterior.
2. **SQL.** Solo consultas preparadas con PDO. Nunca concatenar entradas del usuario en SQL.
3. **Secretos.** Nunca escribir credenciales ni la clave JWT en el repositorio. Usar `config.php` (ignorado) y mantener `config.ejemplo.php` actualizado y sin valores reales.
4. **Autorización.** Toda ruta REST y toda operación SOAP protegida llama a `exigirRol([...])` según la matriz de roles del SDD (sección 11).
5. **Errores.** REST responde `{"error": "mensaje"}` con el código HTTP correcto (400, 401, 403, 404, 409, 500). SOAP usa `SoapFault`. Nunca exponer SQL, trazas ni credenciales. `display_errors` apagado.
6. **Bitácora.** Todo inicio de sesión (exitoso o fallido) y toda operación de escritura llaman a `registrarActividad()`.
7. **Alcance.** No añadir funciones fuera del SDD (sección 2): nada de web, móvil, OAuth2, Docker, ORM, OpenAPI, rate limiting, facturación, impuestos ni versionado de API.
8. **Criptografía.** No escribir criptografía propia. Contraseñas con `password_hash()` y `password_verify()`.
9. **Stock.** El descuento es un `UPDATE` atómico con `stock >= cantidad`. El estado pasa a "Agotada" si el stock llega a 0; "Disponible" exige stock mayor que 0.
10. **Ventas.** Una moto por venta, con cantidad. Estados: Pendiente, Confirmada, Cancelada. "Cancelada" solo se usa como compensación del orquestador.
11. **Simplicidad.** Ante la duda entre dos soluciones, elegir la más simple que cumpla el documento del docente.

## 6. Flujo de trabajo

- Una rama por módulo (`modulo/seguridad`, `modulo/motos`, `modulo/clientes`, `modulo/ventas`, `modulo/mantenimiento`, `modulo/integracion`, `modulo/cliente`, `docs/...`).
- Pull request hacia `main`; revisión ligera por el tester.
- Commits claros, en español y en imperativo (ejemplo: `Agrega endpoint de disponibilidad de motos`).
- Al terminar una tarea: marcarla en `TODO.md` y añadir una línea en `CHANGELOG.md`.
- Si el código se aparta del SDD, actualizar `docs/SDD.md` en el mismo PR.
- Cada integrante commitea su propio trabajo (código, documentos, pruebas, bitácora) para que el historial refleje las contribuciones.

## 7. Definición de terminado

Un endpoint u operación está terminado cuando:

- Tiene un caso exitoso y un caso de error probados en Postman.
- Tiene pruebas con y sin permiso (401 y 403, o `SoapFault` equivalente).
- Está documentado en el README de su módulo.
- Está registrado en `CHANGELOG.md` y marcado en `TODO.md`.

## 8. Cuando algo no está claro

1. Consultar `docs/SDD.md`.
2. Si el SDD no lo cubre, aplicar el criterio general (lo más simple) y dejar la decisión anotada en la sección "Supuestos pendientes" del SDD.
3. No inventar requisitos nuevos.

## 9. Transparencia sobre el uso de IA

El uso de agentes de IA se declara en una línea en `README.md`. Las decisiones técnicas y éticas se justifican en el informe de decisiones de seguridad y en las reflexiones individuales (RA4).
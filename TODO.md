# TODO – MOTORED 360

Cada fase solo depende de fases anteriores (SDD, sección 14). Marcar con `[x]` al terminar y registrar en `CHANGELOG.md`.

**Fase en curso:** Fase 8 – Pruebas y evidencias de seguridad
**Depende de:** Fase 0 a Fase 7
**Responsables:** SDD y logística (L), Construcción con agentes de IA (C), Pruebas (P), Documentación (D)

> Fase 0 cerrada el 30 de noviembre de 2026 con la versión `[0.0.0]`. Queda pendiente fusionar
> el PR de cierre hacia `main` (F0-08.2).
> Fase 1 diferida al final del proyecto por decisión del equipo (30-11-2026): no contiene
> construcción. La fase 2 toma el modelo de datos de la sección 7 del SDD.
> Fase 2 cerrada el 1 de diciembre de 2026 con la versión `[0.2.0]`, verificada en Windows.
> Fase 3 cerrada el 2 de diciembre de 2026 con la versión `[0.3.0]`, verificada en Windows.
> Fase 4 cerrada el 3 de diciembre de 2026 con la versión `[0.4.0]`, verificada en Windows.
> Fase 5 cerrada el 4 de diciembre de 2026 con la versión `[0.5.0]`, verificada en Windows.
> Fase 6 cerrada el 4 de diciembre de 2026 con la versión `[0.6.0]`, verificada en Windows.
> Fase 7 cerrada el 4 de diciembre de 2026 con la versión `[0.7.0]`, verificada en Windows.

---

## Fase 0 – Gobierno y andamiaje

**Objetivo:** dejar el repositorio listo para que cualquier integrante lo clone dentro de `htdocs` y Apache responda en las tres rutas del proyecto.

### F0-01 Repositorio y control de versiones (L)
- [x] F0-01.1 Crear el repositorio público `MOTORED_360` en GitHub
  - `https://github.com/erickbetancourth/MOTORED_360`
- [x] F0-01.2 Proteger la rama `main` (cambios solo por pull request)
- [x] F0-01.3 Definir las ramas base: `modulo/seguridad`, `modulo/motos`, `modulo/clientes`, `modulo/ventas`, `modulo/mantenimiento`, `modulo/integracion`, `modulo/cliente` y `docs/...`
  - _Acordado: cada rama se crea al abrir su módulo, no todas por adelantado._
- [x] F0-01.4 Dar acceso de escritura a los 5 integrantes
- [x] F0-01.5 Acordar la convención de commits (español, imperativo, mensajes claros)
  - _Documentada en la sección "Convención de commits" del `README.md`._

### F0-02 Archivos de gobierno (L, D)
- [x] F0-02.1 Agregar `docs/SDD.md` (exportado del SDD v1.0)
- [x] F0-02.2 Agregar `AGENTS.md` en la raíz
- [x] F0-02.3 Agregar `TODO.md` en la raíz (este archivo)
- [x] F0-02.4 Agregar `CHANGELOG.md` con la entrada `[0.0.0]` y la plantilla
- [x] F0-02.5 Crear `README.md` inicial: nombre, descripción, integrantes, requisitos, estructura y **declaración de uso de IA** (una línea)

### F0-03 Configuración y secretos (C)
- [x] F0-03.1 Crear `.gitignore` con `config.php`, `vendor/`, archivos de editor y temporales
- [x] F0-03.2 Crear `config.ejemplo.php` con las claves necesarias y sin valores reales: servidor, base, usuario y contraseña de BD, clave JWT, duración del token (3600 s)
- [x] F0-03.3 Verificar con `git status` que `config.php` no aparece como archivo a subir
  - _Comprobado con `git check-ignore -v config.php vendor/`: ambos quedan ignorados._
- [x] F0-03.4 Crear `composer.json` y requerir `firebase/php-jwt`
- [x] F0-03.5 Documentar en el README cómo copiar `config.ejemplo.php` a `config.php` en cada máquina

### F0-04 Estructura de carpetas (C, D)
- [x] F0-04.1 Crear las 10 carpetas numeradas del árbol del docente (`01_ANALISIS` a `10_BITACORA`) con sus subcarpetas
- [x] F0-04.2 Agregar `.gitkeep` en las carpetas vacías para que Git las conserve
- [x] F0-04.3 Crear `04_API_REST/codigo_fuente/nucleo/` (vacía, para la fase 3)
- [x] F0-04.4 Crear un README vacío con título en `04_API_REST`, `05_API_SOAP` y `06_APLICACION_CLIENTE`

### F0-05 Enrutamiento en Apache (C)
- [x] F0-05.1 Crear `.htaccess` en la raíz con `RewriteEngine On`
- [x] F0-05.2 Reescribir `api/` hacia `04_API_REST/codigo_fuente/`
- [x] F0-05.3 Reescribir `soap/` hacia `05_API_SOAP/codigo_fuente/`
- [x] F0-05.4 Reescribir `integracion/` hacia `08_INTEGRACION/orquestacion/`
- [x] F0-05.5 Incluir `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]` para que la cabecera `Authorization` llegue a PHP
- [x] F0-05.6 Crear un `index.php` provisional en cada ruta que devuelva un JSON simple (por ejemplo `{"servicio": "api", "estado": "ok"}`)
  - `api/` e `integracion/` usan `index.php`; `soap/` usa `servicio.php`, el nombre que fija el SDD para la fase 5, para no cambiar el `.htaccess` después.

### F0-06 Verificación del entorno (P)
- [x] F0-06.1 Clonar el repositorio dentro de `htdocs/motored360` en Windows con XAMPP
- [x] F0-06.2 Confirmar que Apache y MariaDB arrancan en XAMPP
  - _Verificado con XAMPP, PHP 8.5.12 y Composer 2.11.3._
- [x] F0-06.3 Ejecutar `composer install` y comprobar que existe `vendor/`
  - _Falló primero por el aviso `PKSA-y2cr-5h3j-g3ys`; se resolvió subiendo `firebase/php-jwt` a `^7.0` (SDD, sección 19). El `composer.lock` no se versiona._
- [x] F0-06.4 Probar en Postman `GET /motored360/api/`, `/soap/` y `/integracion/` (las tres deben responder)
  - _Las tres respondieron con su JSON de servicio en estado `ok`._
- [x] F0-06.5 Enviar una petición con cabecera `Authorization: Bearer prueba` y confirmar que PHP la recibe (`$_SERVER['HTTP_AUTHORIZATION']`)
  - _Respuesta con `"autenticacion": "presente"`: la regla del `.htaccess` funciona en XAMPP._
- [x] F0-06.6 Repetir el clonado en Linux (entorno de construcción) y confirmar que funciona igual
  - _No aplica como prueba funcional: por acuerdo del equipo, Linux solo construye y corrige; la validación es en Windows._
- [x] F0-06.7 Anotar cualquier diferencia de rutas entre Windows y Linux en el README
  - _Documentado como referencia en el README, aclarando que la columna de Linux no está verificada._

### F0-07 Organización del equipo (L, D)
- [x] F0-07.1 Confirmar roles fijos: SDD y logística, construcción con agentes de IA, pruebas, 2 en documentación
  - _Asignados en la tabla de integrantes del `README.md`._
- [x] F0-07.2 Crear `10_BITACORA/seguimiento_equipo.xlsx` con las hojas de bitácora individual, bitácora grupal y actas
  - _Plantilla con cabeceras, formato y fila fija; las filas las llena el equipo (F0-07.3)._
- [x] F0-07.3 Registrar la primera entrada de bitácora de cada integrante
  - _Cerrada por decisión del equipo (30-11-2026): quedaron 3 de 5 entradas. Riesgo asumido sobre RA4 y anotado en el SDD, sección 19._
- [x] F0-07.4 Cada integrante hace al menos un commit propio (por ejemplo, su primera entrada de bitácora)
  - _Cerrada por decisión del equipo (30-11-2026): el historial no refleja a los 5 integrantes. Riesgo asumido sobre RA4 y anotado en el SDD, sección 19._

### F0-08 Cierre de la fase (L)
- [x] F0-08.1 Revisar que todas las tareas de la fase 0 estén marcadas
- [ ] F0-08.2 Abrir un pull request de cierre hacia `main` y hacer la revisión ligera (P)
  - _Único paso pendiente: abrir y fusionar el PR de `fase-0-andamiaje` hacia `main`._
- [x] F0-08.3 Actualizar `CHANGELOG.md` con la versión `[0.0.0]` y su fecha
- [x] F0-08.4 Marcar la fase 0 como cerrada y abrir la fase 1 en este archivo

---

## Criterio de salida de la Fase 0

El repositorio se clona dentro de `htdocs`, `composer install` funciona, las tres rutas (`api/`, `soap/`, `integracion/`) responden en Windows y la cabecera `Authorization` llega a PHP. Ningún secreto está versionado.

---

## Fase 1 – Análisis y diseño

**Objetivo:** producir los documentos y diagramas de RA1 y dejar un diseño suficiente para construir sin consultar nada más (SDD, sección 14).

**Depende de:** Fase 0. **Responsables:** D (redacción), L (revisión), C (contratos técnicos).
**Requisito de entrada:** el documento del docente y las respuestas al cuestionario de definición. El SDD solo los resume; sin los originales no se redactan requisitos.

> **Estado: diferida al final del proyecto (30-11-2026).** No contiene construcción: son
> documentos y diagramas. Las 16 tareas siguen abiertas y se retoman en la fase 9, cuando
> exista el sistema que describen.

### F1-01 Análisis (D)
- [ ] F1-01.1 Planteamiento del problema en `01_ANALISIS/planteamiento_problema.pdf`
- [ ] F1-01.2 Requerimientos funcionales y no funcionales en `01_ANALISIS/requerimientos.pdf`
- [ ] F1-01.3 Casos de uso en `01_ANALISIS/casos_uso.pdf`
- [ ] F1-01.4 Diagrama de arquitectura SOA en `01_ANALISIS/arquitectura_SOA.png`
  - _Los cuatro archivos existen vacíos (0 bytes) y hay que sustituirlos por los definitivos._

### F1-02 Documento conceptual y comparación (D)
- [ ] F1-02.1 Documento conceptual de servicios web
- [ ] F1-02.2 Cuadro comparativo REST frente a SOAP
- [ ] F1-02.3 Justificación de las tecnologías elegidas
- [ ] F1-02.4 Ejemplos de petición y respuesta en HTTP, JSON y XML

### F1-03 Ejercicio UDDI (D)
- [ ] F1-03.1 Entrada de registro con nombre, descripción, endpoint y WSDL
- [ ] F1-03.2 Ejemplo de búsqueda en el registro

### F1-04 Diseño (C, D)
- [ ] F1-04.1 Modelo entidad-relación en `02_DISENO/modelo_entidad_relacion.png`
- [ ] F1-04.2 Diccionario de datos en `02_DISENO/diccionario_datos.pdf`
- [ ] F1-04.3 Contratos de servicios en `02_DISENO/contratos_servicios/` (tablas de las secciones 9 y 10 del SDD)
- [ ] F1-04.4 Diagramas de secuencia del flujo de venta en `02_DISENO/diagramas_secuencia/`

### F1-05 Cierre de la fase (L)
- [ ] F1-05.1 Revisar que cada evidencia de RA1 esté en su carpeta
- [ ] F1-05.2 Actualizar `CHANGELOG.md` con `[0.1.0]` y marcar la fase como cerrada

---

## Fase 2 – Base de datos

**Objetivo:** scripts que corren limpios en el MariaDB de XAMPP y respetan las restricciones de la sección 8 del SDD.

**Depende de:** Fase 0 y Fase 1. **Responsables:** C (scripts), P (verificación).

### F2-01 Esquema (C)
- [x] F2-01.1 Crear `03_BASE_DATOS/motored360.sql` con las seis tablas, InnoDB y `utf8mb4`
- [x] F2-01.2 Añadir las restricciones UNIQUE, FK y CHECK de la sección 8 del SDD
- [x] F2-01.3 Dejar el script idempotente: recrea las tablas sin borrar la base

### F2-02 Datos de prueba (C)
- [x] F2-02.1 Crear `datos_prueba.sql` con administrador, vendedor y técnico (hash bcrypt)
- [x] F2-02.2 Añadir seis motos y cinco clientes de ejemplo, con una moto agotada y una inactiva
- [x] F2-02.3 Documentar credenciales de laboratorio e importación en `03_BASE_DATOS/README.md`

### F2-03 Verificación en XAMPP (P)
- [x] F2-03.1 Ejecutar `motored360.sql` y `datos_prueba.sql` en MariaDB y confirmar que corren limpios
  - _Verificado en Windows: importación sin errores y 6 tablas creadas._
- [x] F2-03.2 Comprobar que los tres hashes insertados son cadenas bcrypt válidas
  - _60 caracteres con prefijo `$2y$12$`; se repite con `password_verify()` en las pruebas de login._
- [x] F2-03.3 Probar las restricciones: documento duplicado, borrado de moto con ventas, stock negativo y "Disponible" con stock 0
  - _Las cuatro pruebas fallaron como se esperaba._

### F2-04 Cierre de la fase (L)
- [x] F2-04.1 Revisar que las tablas coinciden con el SDD, sección 7
- [x] F2-04.2 Actualizar `CHANGELOG.md` con `[0.2.0]` y marcar la fase como cerrada

---

## Fase 3 – Núcleo y seguridad

**Objetivo:** núcleo compartido (PDO, respuestas, errores, JWT, `exigirRol`, `registrarActividad`), login y CRUD de usuarios, con sus pruebas con y sin permiso.

**Depende de:** Fase 0, Fase 1 (diferida) y Fase 2. **Responsables:** C (código), P (pruebas).

### F3-01 Núcleo compartido (C)
- [x] F3-01.1 `nucleo/configuracion.php`: cargar `config.php` y fallar con error controlado si falta
- [x] F3-01.2 `nucleo/bd.php`: conexión PDO única, `utf8mb4`, excepciones y sin prepares emulados
- [x] F3-01.3 `nucleo/respuestas.php`: `responder()`, `responderError()` y `leerJson()`
- [x] F3-01.4 `nucleo/jwt.php`: emitir y validar HS256 con `sub`, `usuario`, `rol`, `iat`, `exp`
- [x] F3-01.5 `nucleo/autorizacion.php`: `exigirRol()` a partir de `Authorization: Bearer`
- [x] F3-01.6 `nucleo/bitacora.php`: `registrarActividad()` con fallo silencioso registrado en el log
- [x] F3-01.7 `nucleo/arranque.php`: `display_errors` apagado, autoload de Composer y carga del núcleo

### F3-02 Login (C)
- [x] F3-02.1 `POST auth/login` con `password_verify()` que devuelve token, expiración, rol y nombre
- [x] F3-02.2 Registrar el intento en la bitácora: exitoso, fallido y usuario inactivo
- [x] F3-02.3 Errores controlados: 400 si faltan campos, 401 con credenciales inválidas, 403 si está inactivo

### F3-03 Usuarios (C)
- [x] F3-03.1 `GET usuarios` y `GET usuarios/{id}`
- [x] F3-03.2 `POST usuarios` con `password_hash()` y 409 si el usuario se repite
- [x] F3-03.3 `PUT usuarios/{id}` con nombre, rol, activo y contraseña opcional
- [x] F3-03.4 `DELETE usuarios/{id}` con 409 si tiene ventas o mantenimientos
- [x] F3-03.5 Todas las rutas de usuarios exigen rol administrador

### F3-04 Enrutador y pruebas (C, P)
- [x] F3-04.1 Enrutador del front controller con rutas y 404 en JSON
- [x] F3-04.2 Pruebas en Postman: caso exitoso, 400, 401 sin token, 401 con token inválido, 403 por rol y 404
  - _Confirmadas por el tester en Windows el 2 de diciembre de 2026._
- [x] F3-04.3 Documentar los endpoints en `04_API_REST/README.md`

### F3-05 Cierre de la fase (L)
- [x] F3-05.1 Revisar que la bitácora quedó poblada con logins exitosos y fallidos
- [x] F3-05.2 Actualizar `CHANGELOG.md` con `[0.3.0]` y marcar la fase como cerrada

---

## Fase 4 – API REST de inventario y clientes

**Objetivo:** endpoints de motos y clientes de la sección 9 del SDD, con validaciones, 409 controlados y `descontar`/`reponer` atómicos.

**Depende de:** Fase 3. **Responsables:** C (código), P (pruebas).

### F4-01 Motos (C)
- [x] F4-01.1 `GET motos` y `GET motos/{id}` con los tres roles
- [x] F4-01.2 `GET motos/{id}/disponibilidad` con stock, estado y disponible
- [x] F4-01.3 `POST`, `PUT` y `DELETE` solo para administrador, con el estado derivado del stock
- [x] F4-01.4 `POST motos/{id}/descontar` atómico, con 409 si el stock no alcanza
- [x] F4-01.5 `POST motos/{id}/reponer`, que reactiva las motos agotadas
- [x] F4-01.6 409 al borrar una moto con ventas o mantenimientos

### F4-02 Clientes (C)
- [x] F4-02.1 `GET clientes` y `GET clientes/{id}` con los tres roles
- [x] F4-02.2 `POST` y `PUT` para administrador y vendedor, con documento único y correo validado
- [x] F4-02.3 `DELETE` solo para administrador, con 409 si el cliente tiene ventas
- [x] F4-02.4 `GET clientes/{id}/ventas` con el historial de compras

### F4-03 Núcleo de validación (C)
- [x] F4-03.1 `nucleo/validacion.php` con `campoTexto`, `campoEntero` y `campoDecimal`
- [x] F4-03.2 `esDuplicado`, `esClaveForanea` y `actorDeSesion` en el núcleo compartido

### F4-04 README y pruebas (C, P)
- [x] F4-04.1 Documentar motos y clientes en `04_API_REST/README.md`
- [x] F4-04.2 Pruebas en Postman: por endpoint un caso exitoso y uno de error, más 401 y 403
  - _Confirmadas por el tester en Windows el 3 de diciembre de 2026._

### F4-05 Cierre de la fase (L)
- [x] F4-05.1 Revisar que la bitácora registra los descuentos y las reposiciones
- [x] F4-05.2 Actualizar `CHANGELOG.md` con `[0.4.0]` y marcar la fase como cerrada

---

## Fase 5 – Servicio SOAP y WSDL

**Objetivo:** `servicio.wsdl` escrito a mano (rpc/literal) y las ocho operaciones de Ventas y Mantenimiento, con `SoapFault` en lugar de errores HTTP.

**Depende de:** Fase 4. **Responsables:** C (código), P (pruebas).

### F5-01 WSDL y entrada SOAP (C)
- [x] F5-01.1 `05_API_SOAP/servicio.wsdl` rpc/literal con las ocho operaciones
- [x] F5-01.2 `servicio.php` con `SoapServer`, el núcleo compartido y la caché de WSDL desactivada
- [x] F5-01.3 Traducción de `ErrorHttp` a los cinco `SoapFault` del SDD

### F5-02 Ventas (C)
- [x] F5-02.1 `registrarVenta` valida cliente, moto y stock, y crea la venta Pendiente
- [x] F5-02.2 `confirmarVenta` y `cancelarVenta` con transiciones controladas
- [x] F5-02.3 `consultarVenta` y `listarVentas`

### F5-03 Mantenimiento (C)
- [x] F5-03.1 `registrarCita` con fecha válida y cita Programada
- [x] F5-03.2 `actualizarEstadoCita` con los tres estados
- [x] F5-03.3 `consultarHistorialMoto` por moto

### F5-04 Documentación y pruebas (C, P)
- [x] F5-04.1 README con la tabla de operaciones y XML de ejemplo en `ejemplos_xml/`
- [x] F5-04.2 Pruebas en Postman con XML crudo: éxito, `Client.Autenticacion`, `Client.Autorizacion`, `Client.Validacion` y `Client.NoEncontrado`
  - _Confirmadas por el tester en Windows el 4 de diciembre de 2026._

### F5-05 Cierre de la fase (L)
- [x] F5-05.1 Verificar en Windows que la cabecera `Authorization` llega al servicio SOAP
- [x] F5-05.2 Actualizar `CHANGELOG.md` con `[0.5.0]` y marcar la fase como cerrada

---

## Fase 6 – Integración

**Objetivo:** fachada con el adaptador SOAP a JSON y el orquestador del flujo de venta, con las compensaciones de los pasos 4 y 5.

**Depende de:** Fase 5. **Responsables:** C (código), D (diagramas), P (pruebas).

### F6-01 Fachada y adaptador (C)
- [x] F6-01.1 `08_INTEGRACION/orquestacion/index.php` enruta `POST venta-completa`, `GET ventas/{id}` y `GET motos/{id}/mantenimientos`
- [x] F6-01.2 El adaptador convierte las respuestas XML del SOAP a JSON
- [x] F6-01.3 Los `SoapFault` se traducen a `{"error": ...}` con el código HTTP correspondiente
- [x] F6-01.4 La fachada reenvía el mismo JWT a REST y a SOAP

### F6-02 Orquestación del flujo de venta (C)
- [x] F6-02.1 Flujo feliz de los seis pasos: cliente, disponibilidad, `registrarVenta`, `descontar`, `confirmarVenta` y respuesta consolidada
- [x] F6-02.2 Falla el descuento: `cancelarVenta` y registro del error en bitácora
- [x] F6-02.3 Falla la confirmación: `reponer`, `cancelarVenta` y registro del error en bitácora

### F6-03 Documentación y diagramas (D)
- [x] F6-03.1 README de `08_INTEGRACION` con rutas, flujo de venta y tabla de compensaciones
- [x] F6-03.2 Diagrama de orquestación en `08_INTEGRACION/diagramas/`
- [x] F6-03.3 Diagrama de coreografía como representación, sin implementar

### F6-04 Pruebas (P)
- [x] F6-04.1 Postman: flujo feliz con la respuesta JSON consolidada
- [x] F6-04.2 Postman: fallo provocado en el paso 4 y en el paso 5, con la venta compensada y la bitácora registrada
  - _Confirmadas por el tester en Windows el 4 de diciembre de 2026._

### F6-05 Cierre de la fase (L)
- [x] F6-05.1 Actualizar `CHANGELOG.md` con `[0.6.0]` y marcar la fase como cerrada

---

## Fase 7 – Cliente Python

**Objetivo:** cliente de consola que consume REST, SOAP con `zeep` y la fachada, con manejo legible de errores.

**Depende de:** Fase 6. **Responsables:** C (código), P (pruebas).

### F7-01 Login y menú (C)
- [x] F7-01.1 Estructura del cliente, `requirements.txt` y configuración en `06_APLICACION_CLIENTE/configuracion/`
- [x] F7-01.2 Login contra `POST auth/login`, token en memoria y rol visible
- [x] F7-01.3 Menú de consola con las opciones de consulta y operación

### F7-02 Consumo REST (C)
- [x] F7-02.1 Consultas de motos y clientes: listar, ver, disponibilidad e historial
- [x] F7-02.2 Operaciones de escritura permitidas según el rol

### F7-03 Consumo SOAP con `zeep` (C)
- [x] F7-03.1 Carga del WSDL por URL y operaciones de ventas
- [x] F7-03.2 Operaciones de mantenimiento
- [x] F7-03.3 Manejo legible de los `SoapFault`

### F7-04 Venta completa por la fachada (C)
- [x] F7-04.1 `POST venta-completa` desde el menú, con la respuesta consolidada
- [x] F7-04.2 Consulta de venta e historial de mantenimiento por la fachada

### F7-05 Documentación y pruebas (C, P)
- [x] F7-05.1 README con instalación, configuración y uso del menú
- [x] F7-05.2 Demo de punta a punta con los tres servicios
  - _Confirmada por el tester en Windows el 4 de diciembre de 2026._

### F7-06 Cierre de la fase (L)
- [x] F7-06.1 Actualizar `CHANGELOG.md` con `[0.7.0]` y marcar la fase como cerrada

---

## Fase 8 – Pruebas y evidencias de seguridad

**Objetivo:** consolidar las pruebas de REST, SOAP y fachada, las matrices de pruebas y riesgos, las evidencias de acceso autorizado y no autorizado, y el informe de decisiones de seguridad.

**Depende de:** Fase 7. **Responsables:** P (pruebas y evidencias), D (matrices e informe), L (cierre).

### F8-01 Colección Postman y matriz de pruebas (P)
- [x] F8-01.1 `09_PRUEBAS/coleccion_postman.json` con REST, SOAP en XML crudo y fachada
- [x] F8-01.2 `09_PRUEBAS/matriz_pruebas.xlsx` con caso, rol, resultado esperado y obtenido
- [x] F8-01.3 `09_PRUEBAS/pruebas_soap/` con los XML y su resultado

### F8-02 Matriz de riesgos (D)
- [x] F8-02.1 `07_SEGURIDAD/matriz_riesgos.xlsx` con probabilidad, impacto y mitigación

### F8-03 Evidencias de seguridad (P)
- [x] F8-03.1 Evidencias de acceso autorizado y no autorizado en `07_SEGURIDAD/`
- [x] F8-03.2 Pruebas de inyección con entradas manipuladas
- [x] F8-03.3 Matriz de roles de REST y SOAP
- [x] F8-03.4 Análisis escrito de CSRF y MITM

### F8-04 Revisión e informe (D)
- [x] F8-04.1 Revisión de código por módulo registrada en la bitácora
- [x] F8-04.2 Informe de decisiones de seguridad

### F8-05 Cierre de la fase (L)
- [ ] F8-05.1 Actualizar `CHANGELOG.md` con `[0.8.0]` y marcar la fase como cerrada
  - _Pendiente de la confirmación del tester en Windows: ejecutar la colección en Postman y revisar las evidencias._

---

## Fases siguientes (por detallar al abrir cada una)

- Fase 9 – Documentación y sustentación

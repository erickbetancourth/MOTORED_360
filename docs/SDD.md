# SDD – MOTORED 360

Documento de diseño de software · INTEP, Semestre 6 · Servicios Web · Versión 1.0 · 29 de noviembre de 2026

## 1. Propósito y uso de este documento

Este SDD es la fuente de verdad técnica del proyecto MOTORED 360. Se versiona en el repositorio como `docs/SDD.md` y se carga como conocimiento del proyecto para los agentes de IA y el equipo.

**Orden de prevalencia ante conflictos:** 1) documento del docente ("Proyecto final integrador"), 2) respuestas al cuestionario de definición, 3) este SDD.

**Criterio general:** lo que el documento del docente no especifica se asume inexistente; ante un vacío se elige lo que menos trabajo da. Solo se mantiene lo que el documento exige de forma explícita.

## 2. Alcance

**Incluye:** 5 módulos (Motocicletas, Clientes, Ventas, Mantenimiento y posventa, Seguridad y administración), API REST, servicio SOAP con WSDL, cliente de consola en Python, JWT con 3 roles, fachada con adaptador y orquestador, matriz de riesgos, pruebas en Postman y documentación completa según las listas de evidencias RA1–RA4.

**No incluye:** aplicación web, aplicación móvil, OAuth 2.0, Docker, ORM, OpenAPI, rate limiting, bloqueo por intentos fallidos, cierre de sesión, refresh token, pruebas automatizadas, facturación, impuestos, pagos, versionado de API ni demostración práctica de CSRF o MITM.

## 3. Decisiones de tecnología y justificación

Cada tecnología se justifica con tres argumentos: está en la lista del documento, el equipo ya la domina y es lo más simple.

| Componente | Decisión | Nota |
| --- | --- | --- |
| API REST | PHP plano con PDO | Consultas preparadas, sin framework |
| Servicio SOAP | PHP `SoapServer` con WSDL escrito a mano | Un solo `servicio.wsdl` con operaciones de Ventas y Mantenimiento |
| Cliente | Python (consola) | Lenguaje distinto al de los servicios: cumple la regla de interoperabilidad |
| Base de datos | MariaDB (XAMPP) | Una sola base compartida |
| Seguridad | JWT con `firebase/php-jwt` vía Composer | No se escribe criptografía propia; Composer es la dependencia aceptada |
| Pruebas | Postman | SOAP como XML crudo |
| Control de versiones | Git y GitHub público | Secretos en `.gitignore` |
| Entorno | XAMPP local, Linux para construir y Windows para probar | Solo cambian las rutas de `htdocs` |

Dependencias del cliente Python: `requests` (REST y fachada) y `zeep` (SOAP).

## 4. Incoherencias del documento y su resolución

| # | Incoherencia | Decisión |
| --- | --- | --- |
| 1 | El proyecto anterior tenía el WSDL vacío; el documento sí lo exige | El WSDL existe y se usa: `new SoapServer("servicio.wsdl")` |
| 2 | Dos servicios SOAP (Ventas y Mantenimiento) pero un único `servicio.wsdl` en el árbol | Un solo servicio SOAP con las operaciones de ambos módulos |
| 3 | CSRF ligado a sesiones y cookies, pero se usa JWT en cabecera | Solo se pide "analizar": análisis escrito |
| 4 | Mantenimiento de motos sin chasis individual | El inventario es por referencia; el historial queda por modelo |
| 5 | El proyecto anterior tenía credenciales en el código | `config.php` fuera del repositorio y `config.ejemplo.php` versionado |
| 6 | El historial de commits solo reflejaría a quien construye | Cada integrante sube lo suyo (docs, pruebas, bitácora, SDD) |

## 5. Arquitectura

Arquitectura orientada a servicios en capas, con un único servidor Apache y rutas separadas.

```
[ Cliente consola Python ]
   |  HTTP + JSON / XML + Authorization: Bearer <JWT>
   |-------------------------------|------------------------|
   v                               v                        v
 /api/  (REST, JSON)         /soap/ (SOAP, WSDL)     /integracion/ (Fachada)
 Usuarios, Motos, Clientes   Ventas, Mantenimiento   Orquestador + Adaptador
   ^                               ^                        |
   |                               |    llama a REST y SOAP |
   |                               |<-----------------------|
   +---------- nucleo compartido (PDO, JWT, bitacora, errores) ----------+
                                   |
                           MariaDB: motored360
```

**Rutas (un solo puerto de Apache):** `/motored360/api/`, `/motored360/soap/`, `/motored360/integracion/`. Un `.htaccess` en la raíz las reescribe hacia las carpetas del repositorio y reenvía la cabecera `Authorization` a PHP.

**Código compartido:** `04_API_REST/codigo_fuente/nucleo/` (conexión PDO, validación JWT, `registrarActividad()`, respuestas de error). Lo reutilizan SOAP e integración; nunca al revés.

## 6. Estructura del repositorio

```
MOTORED_360/                    (se clona dentro de htdocs/motored360)
  AGENTS.md  CHANGELOG.md  TODO.md  README.md
  .gitignore  .htaccess  composer.json  config.ejemplo.php
  docs/SDD.md
  01_ANALISIS/   planteamiento_problema.pdf, requerimientos.pdf, casos_uso.pdf, arquitectura_SOA.png
  02_DISENO/     modelo_entidad_relacion.png, diccionario_datos.pdf, diagramas_secuencia/, contratos_servicios/
  03_BASE_DATOS/ motored360.sql, datos_prueba.sql
  04_API_REST/   codigo_fuente/ (nucleo/, auth/, usuarios/, motos/, clientes/), documentacion/, README.md
  05_API_SOAP/   codigo_fuente/, servicio.wsdl, ejemplos_xml/, README.md
  06_APLICACION_CLIENTE/ codigo_fuente/, configuracion/, README.md
  07_SEGURIDAD/  autenticacion/, autorizacion/, matriz_riesgos.xlsx, evidencias_pruebas/
  08_INTEGRACION/ patron_fachada/, patron_adaptador/, orquestacion/, diagramas/
  09_PRUEBAS/    coleccion_postman.json, pruebas_soap/, matriz_pruebas.xlsx, evidencias/
  10_BITACORA/   seguimiento_equipo.xlsx
```

Se añaden a la estructura del docente: `AGENTS.md`, `CHANGELOG.md`, `TODO.md`, `docs/SDD.md`, `.gitignore`, `.htaccess`, `composer.json` y `config.ejemplo.php`. `config.php` y `vendor/` no se versionan.

## 7. Modelo de datos

Base `motored360`, MariaDB, InnoDB, utf8mb4. Una sola base compartida por REST, SOAP y fachada.

| Tabla | Campos principales | Restricciones |
| --- | --- | --- |
| `usuarios` | id, usuario, password\_hash, nombre, rol (administrador, vendedor, tecnico), activo, creado\_en | `usuario` UNIQUE |
| `motos` | id, marca, modelo, anio, cilindraje, precio, stock, estado (Disponible, Agotada, Inactiva) | stock >= 0; Disponible exige stock > 0 |
| `clientes` | id, documento, nombre, telefono, correo | `documento` UNIQUE |
| `ventas` | id, cliente\_id, moto\_id, cantidad, precio\_unitario, total, estado (Pendiente, Confirmada, Cancelada), fecha, usuario\_id | FK a clientes, motos y usuarios; sin tabla de detalle |
| `mantenimientos` | id, moto\_id, tipo\_servicio (texto libre), fecha\_cita, estado (Programada, Finalizada, Cancelada), observaciones, usuario\_id | FK a motos y usuarios |
| `bitacora` | id, usuario\_id (nulo si el login falla), accion, recurso, resultado, detalle, fecha | Sin FK obligatoria |

Marca y modelo son campos de texto. El diccionario de datos y el diagrama ER se derivan de esta tabla.

## 8. Reglas de negocio

1. **Motos:** inventario por referencia con cantidad; no se distingue nueva o usada. Stock negativo y reservas no existen. El estado se deriva del stock: "Disponible" con stock mayor que 0 y "Agotada" con 0; "Inactiva" es el único que se fija a mano y sirve para desactivar una referencia.
2. **Descuento de stock:** `UPDATE motos SET stock = stock - :c WHERE id = :id AND stock >= :c`. Si afecta 0 filas, error 409. Si el stock llega a 0, el estado pasa a "Agotada".
3. **Eliminar moto:** borrado físico; la clave foránea lo impide si hay ventas o mantenimientos y la API responde 409 controlado. El estado "Inactiva" sirve para desactivar. Solo el administrador elimina.
4. **Clientes:** documento único; validación básica (campos obligatorios, longitud, correo con `filter_var`). Su historial son solo sus ventas.
5. **Ventas:** una moto por venta, con cantidad. Estados Pendiente, Confirmada y Cancelada. El inventario se descuenta entre `registrarVenta` y `confirmarVenta` con `POST motos/{id}/descontar` (flujo de la sección 12); `confirmarVenta` solo cambia el estado para no descontar dos veces. "Cancelada" no es función de usuario: solo es la compensación del flujo integrado. Registran ventas el vendedor y el administrador.
6. **Mantenimiento:** aplica a cualquier moto del catálogo, vendida o no. Sin reglas de agenda, costos ni repuestos. La cita no se crea automáticamente al vender (RF07, aparte).
7. **Usuarios:** solo los crea el administrador; no hay autoregistro. Existe un administrador por defecto en `datos_prueba.sql`.

## 9. Contratos REST

Base: `/motored360/api/`. Formato JSON. Éxito: 200, 201 o 204. Error: `{"error": "mensaje"}` con el código HTTP correspondiente.

| Método y ruta | Función | Roles |
| --- | --- | --- |
| POST `auth/login` | Recibe usuario y contraseña; devuelve token, expiración y rol | Público |
| GET, POST, PUT, DELETE `usuarios` y `usuarios/{id}` | Administración de usuarios y roles (RF09) | administrador |
| GET `motos`, GET `motos/{id}` | Consultar catálogo (RF01) | todos |
| GET `motos/{id}/disponibilidad` | Stock y estado (RF03) | todos |
| POST, PUT `motos` y `motos/{id}` | Crear y actualizar | administrador |
| DELETE `motos/{id}` | Eliminar | administrador |
| POST `motos/{id}/descontar` | Descuento atómico de stock (usado por el orquestador) | administrador, vendedor |
| POST `motos/{id}/reponer` | Reposición de stock (compensación, ver sección 19) | administrador, vendedor |
| GET `clientes`, GET `clientes/{id}` | Consultar | todos |
| POST, PUT `clientes` y `clientes/{id}` | Crear y actualizar (RF02) | administrador, vendedor |
| DELETE `clientes/{id}` | Eliminar | administrador |
| GET `clientes/{id}/ventas` | Historial de compras | administrador, vendedor |

**Códigos de error:** 400 validación, 401 sin token o token inválido, 403 rol sin permiso, 404 no existe, 409 conflicto (documento duplicado, clave foránea, stock insuficiente), 500 error genérico sin detalles internos.

## 10. Contrato SOAP

Endpoint `/motored360/soap/`, WSDL `servicio.wsdl` escrito a mano (estilo rpc/literal) y probado con el cliente Python. El token JWT viaja en la cabecera HTTP `Authorization`. Los errores se devuelven como `SoapFault`.

| Operación | Módulo | Función | Roles |
| --- | --- | --- | --- |
| `registrarVenta` | Ventas | Valida moto y cliente (RF05) y crea la venta Pendiente | administrador, vendedor |
| `confirmarVenta` | Ventas | Pasa de Pendiente a Confirmada | administrador, vendedor |
| `cancelarVenta` | Ventas | Pasa a Cancelada (solo compensación del orquestador) | administrador, vendedor |
| `consultarVenta`, `listarVentas` | Ventas | Consultas | administrador, vendedor |
| `registrarCita` | Mantenimiento | Crea cita Programada (RF07) | administrador, técnico |
| `actualizarEstadoCita` | Mantenimiento | Programada, Finalizada o Cancelada | administrador, técnico |
| `consultarHistorialMoto` | Mantenimiento | Historial por moto (RF08) | administrador, técnico |

**SoapFault:** `Client.Autenticacion`, `Client.Autorizacion`, `Client.Validacion`, `Client.NoEncontrado`, `Server.Interno` (mensaje genérico).

**Atención del tester:** en Apache/XAMPP la cabecera `Authorization` a veces no llega a PHP. El `.htaccess` incluye `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]`; hay que verificarlo en Windows antes de cerrar la fase 5.

## 11. Seguridad

**Autenticación:** JWT HS256 con `firebase/php-jwt`. Claims: `sub`, `usuario`, `rol`, `iat`, `exp` (1 hora). Sin refresh token ni cierre de sesión. Contraseñas con `password_hash()` y `password_verify()`.

**Autorización:** cada endpoint REST y cada operación SOAP llama a una función común `exigirRol([...])` del núcleo.

**Matriz de roles y permisos**

| Recurso | Administrador | Vendedor | Técnico |
| --- | --- | --- | --- |
| Usuarios | CRUD | — | — |
| Motos | CRUD | Consultar | Consultar |
| Clientes | CRUD | Crear, leer, actualizar | Consultar |
| Ventas | Registrar, confirmar, consultar | Registrar, confirmar, consultar | — |
| Mantenimiento | Crear, leer, actualizar | — | Crear, leer, actualizar |
| Bitácora | Consultar | — | — |

Supuestos propios derivados de las respuestas: eliminar clientes es solo del administrador, y la consulta de la bitácora es solo del administrador.

**Protección de la información:** `config.php` con secretos fuera del repositorio; consultas preparadas en todo acceso a datos; validación de entradas; `display_errors` apagado; los errores no exponen SQL ni credenciales. HTTPS: en el laboratorio local solo se documenta la limitación.

**Bitácora:** `registrarActividad()` se invoca en cada inicio de sesión (exitoso o fallido) y en cada operación de escritura.

**Matriz de amenazas (RA3)**

| Amenaza | Prueba o análisis | Medida |
| --- | --- | --- |
| Inyección SQL | Entradas manipuladas desde Postman (por ejemplo `' OR '1'='1` en documento, id y login) | Consultas preparadas y validación |
| CSRF | Análisis escrito: el token va en cabecera, no en cookie, por lo que el navegador no lo adjunta solo | Si algún día hubiera cookies: tokens CSRF, control de origen y cookies SameSite |
| MITM | Explicación escrita: en HTTP local el JWT viaja en claro | HTTPS y validación de certificados en despliegue real |
| Acceso no autorizado | Llamadas sin token (401) y con rol incorrecto (403) en REST y SOAP | Autenticación y autorización por rol |
| Exposición de datos | Revisar respuestas de error y SoapFault | Mensajes genéricos y minimización de información |

Las pruebas se hacen solo en el entorno de laboratorio propio.

## 12. Integración

**Fachada** (`/integracion/`): interfaz única para el cliente. Reenvía el JWT recibido hacia REST y SOAP. Operaciones: `POST venta-completa`, `GET ventas/{id}`, `GET motos/{id}/mantenimientos`.

**Adaptador:** convierte las respuestas SOAP (XML y `SoapFault`) a JSON, y traduce los fallos SOAP a `{"error": ...}` con código HTTP. No hay formato común de errores entre REST y SOAP; la traducción la hace el adaptador.

**Orquestación** (dentro de la fachada). Flujo de venta:

```
1. REST  GET clientes/{id}            -> el cliente existe
2. REST  GET motos/{id}/disponibilidad -> moto existe y hay stock
3. SOAP  registrarVenta                -> venta Pendiente
4. REST  POST motos/{id}/descontar     -> descuento atómico de stock
5. SOAP  confirmarVenta                -> venta Confirmada
6. Respuesta JSON consolidada al cliente
```

**Manejo de fallos:**

| Falla en | Efecto | Acción |
| --- | --- | --- |
| Paso 1 o 2 | No hay venta | Se devuelve el error (404 o 409) |
| Paso 3 | No hay venta | Se devuelve el error traducido |
| Paso 4 | Venta Pendiente, stock intacto | `cancelarVenta` y registro del error en bitácora |
| Paso 5 | Stock ya descontado | `reponer` stock, `cancelarVenta` y registro del error en bitácora |

**Coreografía:** solo diagrama que muestre cómo, sin coordinador central, el cambio de estado de una venta a Confirmada podría provocar que Mantenimiento registre una cita inicial y que Inventario actualice su estado. Se presenta como representación, no se implementa.

## 13. Trazabilidad de requerimientos

| Requerimiento | Se cumple con | Fase |
| --- | --- | --- |
| RF01, RF03 | API REST de motos | 4 |
| RF02 | API REST de clientes | 4 |
| RF04, RF05, RF06 | SOAP de ventas más descuento REST, orquestado | 5 y 6 |
| RF07, RF08 | SOAP de mantenimiento | 5 |
| RF09, RF10 | REST de usuarios, login y JWT | 3 |
| RF11 | REST y SOAP consumidos por el cliente Python | 7 |
| RF12 | Orquestador de venta | 6 |
| RF13 | Errores controlados (REST, SoapFault, adaptador) | 3, 4, 5 y 6 |
| RF14 | Contratos, README, colección Postman y WSDL | 1 a 9 |

## 14. Fases de desarrollo

**Regla de dependencia (obligatoria):** una fase solo puede depender de fases con número menor. Ninguna fase necesita código, datos o documentos de una fase posterior para funcionar o para validarse. Cada fase cierra con sus pruebas Postman propias y sus entradas en `CHANGELOG.md` y `TODO.md`. Si una tarea exige algo posterior, se mueve a esa fase posterior.

| Fase | Nombre | Depende de | Producto principal |
| --- | --- | --- | --- |
| 0 | Gobierno y andamiaje | — | Repositorio, archivos de gobierno, configuración |
| 1 | Análisis y diseño | 0 | Documentos RA1, diagramas, contratos |
| 2 | Base de datos | 0, 1 | `motored360.sql`, `datos_prueba.sql` |
| 3 | Núcleo y seguridad | 0, 1, 2 | Login, JWT, roles, bitácora, usuarios |
| 4 | API REST de inventario y clientes | 0 a 3 | Endpoints de motos y clientes |
| 5 | Servicio SOAP y WSDL | 0 a 3 | Ventas y mantenimiento por SOAP |
| 6 | Integración | 0 a 5 | Fachada, adaptador y orquestador |
| 7 | Cliente Python | 0 a 6 | Consola que consume REST, SOAP y fachada |
| 8 | Pruebas y evidencias de seguridad | 0 a 7 | Matrices y evidencias consolidadas |
| 9 | Documentación y sustentación | 0 a 8 | Entrega final |

**Fase 0. Gobierno y andamiaje.** Crear el repositorio público, `.gitignore` (con `config.php` y `vendor/`), `config.ejemplo.php`, `composer.json` con `firebase/php-jwt`, `.htaccess` base, `AGENTS.md`, `CHANGELOG.md`, `TODO.md`, `docs/SDD.md`, `README.md` inicial con la declaración de uso de IA, y el flujo de ramas. *Salida:* el repositorio se clona dentro de `htdocs` y Apache responde en las tres rutas con un mensaje de prueba.

**Fase 1. Análisis y diseño.** Planteamiento del problema, requerimientos, casos de uso, diagrama SOA, cuadro comparativo REST/SOAP, ejemplos HTTP, JSON y XML, documento conceptual de servicios web, ejercicio UDDI (una entrada de registro con nombre, descripción, endpoint y WSDL, más un ejemplo de búsqueda, sin código), justificación de tecnologías, diagrama ER, diccionario de datos, contratos de servicios (tablas de las secciones 9 y 10) y diagramas de secuencia del flujo de venta. *Salida:* el diseño es suficiente para construir sin consultar nada más.

**Fase 2. Base de datos.** Scripts `motored360.sql` y `datos_prueba.sql` (incluye administrador por defecto, un vendedor, un técnico, motos y clientes de ejemplo). *Salida:* ambos scripts corren limpios en MariaDB de XAMPP, y las restricciones UNIQUE, FK y CHECK se comportan según la sección 8.

**Fase 3. Núcleo y seguridad.** `nucleo/` (PDO, respuestas, errores, JWT, `exigirRol`, `registrarActividad`), `POST auth/login`, CRUD de usuarios, rutas protegidas de ejemplo. *Salida:* login correcto e incorrecto, 401 sin token, 403 con rol equivocado, bitácora poblada.

**Fase 4. API REST de inventario y clientes.** Endpoints de la sección 9, validaciones, errores 409 controlados, `descontar` y `reponer` atómicos. *Salida:* por endpoint, un caso exitoso y uno de error en Postman, más pruebas con y sin permiso. README con tabla de endpoints.

**Fase 5. Servicio SOAP y WSDL.** `servicio.wsdl`, `servicio.php`, las 8 operaciones de la sección 10 con validación del token, ejemplos XML y explicación de los componentes del WSDL. El SOAP accede a la base de datos directamente mediante el núcleo; no llama a REST. *Salida:* cada operación probada en Postman con XML crudo, caso exitoso y caso de error, con y sin permiso; la cabecera `Authorization` verificada en Windows.

**Fase 6. Integración.** Fachada, adaptador SOAP a JSON, orquestador del flujo de venta y compensaciones, diagrama de orquestación y diagrama de coreografía. *Salida:* flujo feliz y los fallos de los pasos 4 y 5 provocados a propósito y registrados en bitácora.

**Fase 7. Cliente Python.** Menú de consola con login, consultas y operaciones REST, operaciones SOAP con `zeep`, venta completa por la fachada y manejo de errores legible. Configuración en `06_APLICACION_CLIENTE/configuracion/`. *Salida:* demo completa de punta a punta desde el cliente.

**Fase 8. Pruebas y evidencias de seguridad.** Consolidar `coleccion_postman.json`, `matriz_pruebas.xlsx`, pruebas SOAP, `matriz_riesgos.xlsx`, evidencias de acceso autorizado y no autorizado, pruebas de inyección, análisis escrito de CSRF y MITM, matriz de roles, revisión de código por módulo e informe de decisiones de seguridad. *Salida:* toda la sección "Evidencias RA3" del documento queda cubierta.

**Fase 9. Documentación y sustentación.** READMEs finales, instrucciones de instalación y ejecución desde cero, bitácora, actas, autoevaluación y coevaluación, reflexiones individuales, revisión del árbol contra la sección 9 del documento del docente y ensayo de la demo en vivo. *Salida:* un integrante que no construyó el sistema lo instala y lo ejecuta siguiendo solo el README.

## 15. Estrategia de pruebas

- Solo Postman, manuales, documentadas en `matriz_pruebas.xlsx`.
- Mínimo por endpoint u operación: un caso exitoso y uno de error.
- Por rol: pruebas con permiso y sin permiso, en REST y SOAP (RA3).
- Pruebas de inyección SQL con entradas manipuladas, solo contra el laboratorio propio.
- Revisión de código ligera por módulo, a cargo del tester, registrada en la bitácora.
- Plataforma de prueba: Windows con XAMPP y Postman; construcción en Linux.

## 16. Equipo, Git y evidencias RA4

| Rol | Cantidad | Responsabilidad |
| --- | --- | --- |
| SDD y logística | 1 | Mantener SDD, TODO, fechas y bitácora general |
| Construcción con agentes de IA | 1 | Implementar el código siguiendo `AGENTS.md` |
| Pruebas | 1 | Postman, matrices, revisión de código, verificación en Windows |
| Documentación | 2 | Documentos RA1, READMEs, informes, actas |

**Git:** una rama por módulo (`modulo/seguridad`, `modulo/motos`, `modulo/clientes`, `modulo/ventas`, `modulo/mantenimiento`, `modulo/integracion`, `modulo/cliente`, `docs/...`), PR hacia `main`, mensajes de commit claros. **Todos** los integrantes commitean lo suyo (documentos, pruebas, bitácora, SDD) para que el historial refleje las contribuciones. Evidencias RA4: bitácora individual y grupal, historial de commits, actas, autoevaluación, coevaluación y reflexión final individual.

## 17. Archivos de gobierno del repositorio

### 17.1 `AGENTS.md`

```markdown
# AGENTS.md – MOTORED 360

## Contexto
Plataforma de servicios web (REST + SOAP) para motocicletas. Proyecto académico INTEP.
Fuente de verdad: docs/SDD.md. Ante conflicto, manda el documento del docente.

## Stack
PHP plano + PDO, PHP SoapServer con WSDL a mano, MariaDB (XAMPP), JWT con firebase/php-jwt,
cliente Python (requests, zeep). Idioma de código, rutas y documentos: español.

## Reglas obligatorias
1. Trabajar por fases (SDD sección 14). Nunca implementar algo que dependa de una fase posterior.
2. Solo consultas preparadas con PDO. Nunca concatenar entradas en SQL.
3. Nunca escribir secretos en el repositorio. Usar config.php (ignorado) y actualizar config.ejemplo.php.
4. Toda ruta protegida llama a exigirRol() según la matriz del SDD sección 11.
5. Errores: REST responde {"error": "..."} con código HTTP; SOAP usa SoapFault; nunca exponer SQL ni trazas.
6. Toda escritura y todo login llaman a registrarActividad().
7. No añadir funciones fuera del alcance (SDD sección 2). Ante la duda, lo más simple.
8. No escribir criptografía propia.

## Flujo de trabajo
- Una rama por módulo; PR hacia main; commits claros en español.
- Al terminar una tarea: marcarla en TODO.md y añadir una línea en CHANGELOG.md.
- Si el código se desvía del SDD, actualizar el SDD en el mismo PR.

## Definición de terminado
Endpoint u operación con caso exitoso y de error probados en Postman, con y sin permiso,
y documentado en el README del módulo.

## Transparencia
El uso de IA se declara en README.md.
```

### 17.2 `CHANGELOG.md`

Formato Keep a Changelog; una versión por fase cerrada.

```markdown
# Changelog
Formato: Keep a Changelog. Versiones: 0.<fase>.0 al cerrar cada fase.

## [Sin publicar]

## [0.0.0] - 2026-11-29
### Añadido
- Fase 0: SDD v1.0 (docs/SDD.md), AGENTS.md, TODO.md y CHANGELOG.md.

<!-- Plantilla de cada entrada:
## [0.N.0] - AAAA-MM-DD
### Añadido | Cambiado | Corregido | Seguridad
- Descripción breve (Fase N, módulo, autor)
-->
```

### 17.3 `TODO.md`

```markdown
# TODO – MOTORED 360
Cada fase solo depende de las anteriores. Marcar con [x] al terminar.

## Fase 0 – Gobierno y andamiaje
- [ ] F0-01 Repositorio público, .gitignore, composer.json, config.ejemplo.php
- [ ] F0-02 AGENTS.md, CHANGELOG.md, TODO.md, docs/SDD.md, README con declaración de IA
- [ ] F0-03 .htaccess con rutas api/, soap/, integracion/ y cabecera Authorization

## Fase 1 – Análisis y diseño
- [ ] F1-01 Documentos de 01_ANALISIS y diagrama SOA
- [ ] F1-02 Cuadro REST/SOAP, ejemplos HTTP/JSON/XML, documento conceptual
- [ ] F1-03 Ejercicio UDDI documentado
- [ ] F1-04 ER, diccionario de datos, contratos, diagramas de secuencia

## Fase 2 – Base de datos
- [ ] F2-01 motored360.sql  - [ ] F2-02 datos_prueba.sql (admin por defecto)

## Fase 3 – Núcleo y seguridad
- [ ] F3-01 nucleo/ (PDO, errores, JWT, exigirRol, registrarActividad)
- [ ] F3-02 login  - [ ] F3-03 CRUD usuarios  - [ ] F3-04 pruebas con y sin permiso

## Fase 4 – API REST
- [ ] F4-01 Motos (CRUD, disponibilidad, descontar, reponer)
- [ ] F4-02 Clientes (CRUD, historial)  - [ ] F4-03 README y Postman de la fase

## Fase 5 – SOAP
- [ ] F5-01 servicio.wsdl  - [ ] F5-02 operaciones de ventas  - [ ] F5-03 operaciones de mantenimiento
- [ ] F5-04 ejemplos XML y Postman  - [ ] F5-05 verificar Authorization en Windows

## Fase 6 – Integración
- [ ] F6-01 Fachada  - [ ] F6-02 Adaptador  - [ ] F6-03 Orquestador y compensaciones
- [ ] F6-04 Diagramas de orquestación y coreografía

## Fase 7 – Cliente Python
- [ ] F7-01 Login y menú  - [ ] F7-02 REST  - [ ] F7-03 SOAP  - [ ] F7-04 Venta por fachada

## Fase 8 – Pruebas y seguridad
- [ ] F8-01 Colección Postman y matriz de pruebas  - [ ] F8-02 Matriz de riesgos
- [ ] F8-03 Análisis CSRF y MITM  - [ ] F8-04 Informe de decisiones de seguridad
- [ ] F8-05 Revisiones de código por módulo

## Fase 9 – Documentación y sustentación
- [ ] F9-01 READMEs finales e instalación desde cero  - [ ] F9-02 Bitácora, actas, coevaluación
- [ ] F9-03 Reflexiones individuales  - [ ] F9-04 Ensayo de demo en vivo
```

## 18. Mapa de evidencias del docente

| Resultado | Evidencia | Carpeta | Fase |
| --- | --- | --- | --- |
| RA1 | Documento conceptual, diagrama SOA, cuadro REST/SOAP, ejemplos HTTP/JSON/XML, WSDL explicado, ejercicio UDDI | `01_ANALISIS`, `02_DISENO`, `05_API_SOAP` | 1 y 5 |
| RA2 | Modelo de BD, código de APIs, WSDL, colecciones de prueba, cliente funcional, evidencia de integración | `03_`, `04_`, `05_`, `06_`, `09_` | 2 a 7 |
| RA3 | Autenticación, matriz de roles, pruebas con y sin acceso, matriz de riesgos, manejo de errores, orquestación o coreografía, patrones, informe de decisiones de seguridad | `07_SEGURIDAD`, `08_INTEGRACION`, `09_PRUEBAS` | 3, 6 y 8 |
| RA4 | Bitácora, commits, actas, autoevaluación, coevaluación, reflexión | `10_BITACORA`, historial Git | 0 a 9 |

## 19. Supuestos pendientes de validar

Estas decisiones son propuestas de este SDD, no vienen del cuestionario:

1. **Reposición de stock.** El cuestionario solo describe la compensación del paso 4. Para cubrir la falla del paso 5 se añade `POST motos/{id}/reponer`. Alternativa más simple: no añadirlo y documentar el riesgo.
2. **Estilo del WSDL** rpc/literal, elegido por simplicidad con `SoapServer` y `zeep`.
3. **Permisos derivados:** eliminar clientes y consultar la bitácora solo para el administrador; confirmar y cancelar ventas para vendedor y administrador.
4. **Estructura de rutas** con `.htaccess` en la raíz y núcleo compartido dentro de `04_API_REST`.
5. **Preguntas abiertas para el docente (si da tiempo):** si el `.xlsx` de matrices puede sustituirse por `.md`, y si se acepta un diagrama de coreografía sin implementación.
6. **Versión de `firebase/php-jwt`.** Se exige `^7.0` en lugar de `^6.x`. La rama 6 está afectada por el aviso `PKSA-y2cr-5h3j-g3ys` (`CVE-2025-45769`, "weak encryption", estado disputado en NVD), y desde Composer 2.9 esa versión queda bloqueada al instalar sin `composer.lock`. Se descartó la alternativa de añadir el aviso a `config.audit.ignore`: silencia la comprobación para todo el proyecto y `config.audit` está deprecado en Composer 2.10+. La API usada (`JWT::encode($payload, $clave, 'HS256')` y `JWT::decode($jwt, new Key($clave, 'HS256'))`) es la misma en ambas ramas. El `composer.lock` no se versiona: el proyecto se instala y se prueba en una sola máquina (Windows), así que no se persigue reproducibilidad entre equipos.
7. **Bitácora y autoría de los commits.** Por decisión del equipo (30 de noviembre de 2026), la fase 0 se cierra sin la primera entrada de bitácora de los 5 integrantes ni un commit propio por integrante: el historial de commits no refleja las contribuciones individuales. Se asume el riesgo sobre la evidencia RA4 y queda anotado aquí para que la decisión sea visible y reversible.
8. **Orden de las fases.** Por decisión del equipo (30 de noviembre de 2026), la fase 1 (análisis y diseño) se difiere al final del proyecto porque no contiene construcción. La fase 2 construye el esquema a partir de la sección 7 de este documento y la fase 1 se retoma en la fase 9, cuando los documentos puedan describir el sistema ya construido. Consecuencia: durante las fases 2 a 8 el repositorio tendrá el código antes que su documentación de diseño.
9. **Borrado del propio usuario y método no permitido.** Un administrador no puede eliminarse a sí mismo: el intento devuelve 409 con "No puede eliminar su propio usuario." Se prefiere eso a permitir que el sistema quede sin administrador o que el token en uso apunte a un usuario inexistente. Además, una ruta existente llamada con un método que no admite responde 400 ("Método no permitido para esta ruta.") porque la lista de códigos del SDD (sección 12) no incluye 405.
10. **Descuento de stock en la venta.** La sección 8 decía que el inventario se descuenta al confirmar, pero el flujo integrado de la sección 12 descuenta por REST antes de `confirmarVenta`. Se resuelve a favor de la sección 12: `confirmarVenta` solo cambia el estado y el orquestador es quien descuenta y repone.
11. **WSDL por URL.** Además del archivo `05_API_SOAP/servicio.wsdl`, el servicio publica el contrato en `GET /motored360/soap/?wsdl` para que Postman y `zeep` lo importen por URL. Es el mismo archivo, sin generación automática.
12. **Reenvío del token en la fachada.** La fachada no emite tokens nuevos: reenvía tal cual la cabecera `Authorization: Bearer` del cliente hacia REST y SOAP (aprobado por el equipo el 4 de diciembre de 2026). Así la identidad del actor se mantiene en la bitácora de todos los servicios y no hace falta un mecanismo de tokens internos. La fachada valida el token una vez con `exigirRol()` para conocer al actor y rechazar pronto; cada servicio de destino lo vuelve a validar.
13. **Código HTTP de los `SoapFault`.** `SoapServer` responde HTTP 500 cuando lanza un `SoapFault`, aunque el fallo sea de negocio (validación, autorización o recurso inexistente). El código real viaja en `faultcode`. La colección de Postman y las pruebas SOAP lo comprueban así; no se fuerza otro código HTTP porque el SDD no lo exige.
14. **Evidencias sin secretos.** Las evidencias de seguridad no guardan tokens completos ni contraseñas reales: el token se muestra recortado y la respuesta del login se redacta con `<token recortado>` antes de versionarse.

## 20. Declaración de uso de IA

El equipo usa agentes de IA para construir el código y apoyar la documentación. El documento del docente no lo restringe. Se declara con una línea en `README.md` y las decisiones técnicas y éticas se justifican en el informe de decisiones de seguridad y en las reflexiones individuales (RA4).

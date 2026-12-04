# Revisión de código por módulo

Revisión ligera hecha al cerrar la fase 8, módulo por módulo. No sustituye a la
validación funcional del tester en Windows: la complementa con una lectura del código
orientada a seguridad, errores y consistencia con el SDD.

**Fecha:** 4 de diciembre de 2026
**Alcance:** código de las fases 2 a 7 (`03_BASE_DATOS`, `04_API_REST`, `05_API_SOAP`,
`08_INTEGRACION`, `06_APLICACION_CLIENTE`).
**Criterios:** consultas preparadas, autorización, manejo de errores, secretos,
bitácora, atomicidad del stock y coherencia con el SDD.

## Resultado por módulo

| Módulo | Archivos revisados | Comprobaciones | Hallazgos | Resultado |
| --- | --- | --- | --- | --- |
| Base de datos | `motored360.sql`, `datos_prueba.sql` | Claves, UNIQUE, FK, CHECK de estado y stock, datos de prueba | Ninguno | Aprobado |
| Núcleo y seguridad | `nucleo/pdo.php`, `jwt.php`, `autorizacion.php`, `errores.php`, `bitacora.php`, `auth/login.php` | Consultas preparadas, `password_hash`/`password_verify`, `exigirRol`, `display_errors` apagado, bitácora de login | Ninguno | Aprobado |
| REST – Motos | `motos/motos.php`, `index.php` | Validación de campos, `UPDATE` atómico con `stock >= cantidad`, 409 controlados, permisos por método | Ninguno | Aprobado |
| REST – Clientes | `clientes/clientes.php`, `index.php` | Validación, duplicados con 409, permisos de escritura y borrado | Ninguno | Aprobado |
| REST – Usuarios | `usuarios/usuarios.php`, `index.php` | Solo administrador, hash de contraseña, no borrarse a sí mismo (409) | Ninguno | Aprobado |
| SOAP | `servicio_soap.php`, `ventas.php`, `mantenimiento.php`, `servicio.wsdl` | `exigirRol` por operación, traducción a `SoapFault`, tipos simples en el WSDL | El `soap:address` apunta a `localhost/motored360`; documentado y el cliente lo sustituye por la URL configurada (SDD §19.11) | Aprobado |
| Integración | `patron_fachada/fachada.php`, `patron_adaptador/adaptador_soap.php`, `orquestacion/index.php` | Reenvío del JWT, compensaciones de los pasos 4 y 5, traducción de errores | Ninguno | Aprobado |
| Cliente Python | `cliente.py`, `servicios.py` | Token en memoria, sin secretos en disco, errores legibles, sin `verify=False` | Ninguno | Aprobado |
| Pruebas y evidencias | `09_PRUEBAS`, `07_SEGURIDAD` | Tokens recortados en las evidencias, resultados reales, sin credenciales completas | Se corrigió la redacción de un token que aparecía completo en la respuesta de login | Aprobado |

## Comprobaciones transversales

| Comprobación | Resultado | Evidencia |
| --- | --- | --- |
| Ninguna entrada del usuario se concatena en SQL | Cumple: todas las consultas con datos usan `prepare`/`execute`; `query()` solo con SQL constante | `grep` sobre `04_API_REST` y `05_API_SOAP` |
| Toda ruta y operación protegida llama a `exigirRol` | Cumple | `04_API_REST/codigo_fuente/index.php`, `05_API_SOAP/codigo_fuente/servicio_soap.php` |
| Los errores no exponen SQL, trazas ni credenciales | Cumple: REST `{"error": ...}`, SOAP `SoapFault` con mensajes de negocio | `07_SEGURIDAD/autenticacion/evidencias.md` |
| Secretos fuera del repositorio | Cumple: `config.php` y `vendor/` en `.gitignore` | `.gitignore`, `config.ejemplo.php` |
| Contraseñas con `password_hash` | Cumple | `usuarios/usuarios.php`, `auth/login.php` |
| Stock atómico | Cumple: `UPDATE ... WHERE stock >= :minimo` y `rowCount()` | `motos/motos.php` |
| Bitácora en login y escrituras | Cumple | `nucleo/bitacora.php` y llamadas en cada módulo |
| Dependencia JWT sin el CVE | Cumple: `firebase/php-jwt ^7.0` | `composer.json` |

## Observaciones y riesgos aceptados

1. **HTTP en el laboratorio.** No hay TLS; el análisis de MITM lo declara y propone
   HTTPS para producción. No es un defecto del código, es una limitación del entorno.
2. **Sin rate limiting ni bloqueo por intentos.** Fuera del alcance del SDD (§2). Se
   registra como riesgo residual medio (R-08).
3. **`soap:address` fijo en el WSDL.** El cliente Python y `zeep` lo sustituyen por la
   URL configurada; queda documentado en el README del cliente y en el SDD.
4. **Tokens en las evidencias.** Se muestran recortados a propósito; la respuesta del
   login se redacta con `<token recortado>` antes de guardarse.

## Registro en la bitácora

La revisión se registra en `10_BITACORA/seguimiento_equipo.xlsx`, hoja «Bitácora
individual», con una fila por módulo, el rol de pruebas como responsable y la
referencia a este documento. La confirmación funcional en Windows de las fases 0 a 7
ya está anotada en `TODO.md` y `CHANGELOG.md`.

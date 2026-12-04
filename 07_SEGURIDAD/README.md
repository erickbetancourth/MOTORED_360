# 07 – Seguridad

Evidencias de autenticación y autorización, pruebas de inyección, matriz de riesgos,
matriz de roles, análisis de CSRF y MITM, revisión de código e informe de decisiones de
seguridad.

## Estado

Fase 8: evidencias generadas contra el servicio real, matrices completas y análisis
escritos. Pendiente la confirmación del tester en Windows.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `autenticacion/evidencias.md` | Login correcto e incorrecto, token expirado, manipulado y firmado con otra clave |
| `autorizacion/evidencias.md` | 401 y 403 en REST, `SoapFault` de autorización y 403 de la fachada |
| `evidencias_pruebas/inyeccion.md` | Entradas manipuladas y comprobación de que las tablas siguen intactas |
| `evidencias_pruebas/matriz_roles.md` | Matriz de roles de REST y SOAP con el código donde se aplica |
| `matriz_riesgos.xlsx` | 17 riesgos con probabilidad, impacto, nivel, mitigación y riesgo residual |
| `analisis_csrf_mitm.md` | Análisis escrito de CSRF y MITM |
| `revision_codigo.md` | Revisión ligera por módulo y comprobaciones transversales |
| `informe_decisiones_seguridad.md` | Decisiones, motivos, riesgos aceptados y criterios éticos |

## Cómo se generaron las evidencias

Las evidencias no se escribieron a mano: se obtuvieron con peticiones reales contra el
servicio local (PHP 8.3.6 y MariaDB 10.11) y se guardaron con la petición y la respuesta.
Los tokens se muestran **recortados** y la respuesta del login se redacta con
`<token recortado>`; no se guardan credenciales ni tokens completos en el repositorio.

## Resumen de controles

| Control | Implementación | Evidencia |
| --- | --- | --- |
| Autenticación | JWT HS256 con `firebase/php-jwt`, 1 hora | `autenticacion/evidencias.md` |
| Contraseñas | `password_hash` / `password_verify` | `revision_codigo.md` |
| Autorización | `exigirRol([...])` en REST, SOAP y fachada | `autorizacion/evidencias.md` |
| Inyección SQL | PDO con prepares reales | `evidencias_pruebas/inyeccion.md` |
| Errores | `display_errors` apagado, mensajes de negocio | `informe_decisiones_seguridad.md` |
| Auditoría | `registrarActividad()` en login y escrituras | `revision_codigo.md` |
| Secretos | `config.php` y `vendor/` fuera del repositorio | `.gitignore` |

Las limitaciones del laboratorio (HTTP sin TLS, sin rate limiting) se documentan como
riesgos residuales en `matriz_riesgos.xlsx` y en el análisis de CSRF y MITM.

# Análisis de CSRF y MITM

Este documento cubre el análisis escrito que pide el SDD (sección 11 y fase 8). No se
implementan mecanismos adicionales porque el proyecto no tiene cliente web ni usa
cookies: el alcance del SDD excluye CSRF práctico y HTTPS en el laboratorio.

## CSRF (Cross-Site Request Forgery)

**Qué es.** Un sitio externo hace que el navegador de la víctima envíe una petición
autenticada al servicio, aprovechando que el navegador adjunta solo las credenciales
(cookies, autenticación básica o certificados) sin que la víctima lo note.

**Por qué no aplica en MOTORED 360.**

1. La autenticación usa **JWT en la cabecera `Authorization: Bearer`**. Esa cabecera
   no la añade el navegador de forma automática: la pone el código del cliente.
2. La API **no usa cookies de sesión** ni `Set-Cookie`. Sin cookies no hay credencial
   ambiental que un sitio externo pueda reutilizar.
3. El cliente oficial es una **aplicación de consola en Python**, no un formulario web
   ni una SPA. Un sitio externo no puede obligar a ese cliente a enviar el token.
4. Las peticiones que escriben exigen `Content-Type: application/json` o
   `text/xml` y un cuerpo con la estructura esperada; un formulario HTML simple no
   puede reproducirlas sin superar la política de mismo origen del navegador.

**Conclusión.** El riesgo de CSRF es bajo en el diseño actual. Queda documentado como
riesgo residual bajo en `matriz_riesgos.xlsx` (R-07).

**Qué haría falta si algún día se añadiera un cliente web con cookies.**

- Tokens CSRF sincronizados por sesión y validados en cada escritura.
- Cabecera `SameSite=Lax` o `Strict` en las cookies de sesión.
- Validación del origen (`Origin` / `Referer`) para las peticiones que escriben.
- Mantener el JWT en memoria y no en `localStorage` persistente, o usar cookies
  `HttpOnly` con las protecciones anteriores.

Nada de esto se implementa porque el SDD excluye la aplicación web.

## MITM (Man in the Middle)

**Qué es.** Un atacante se coloca entre el cliente y el servidor y puede leer o
modificar el tráfico. En HTTP sin TLS, el JWT y los datos de negocio viajan en claro.

**Situación en el laboratorio.** El proyecto se ejecuta en `http://localhost` con
XAMPP. Todo el tráfico se queda en la máquina de pruebas, así que no hay una red
externa donde interponerse. Aun así, la limitación es real y se declara:

- El JWT viaja en la cabecera `Authorization` sin cifrar.
- Las contraseñas viajan en el cuerpo del `POST /api/auth/login` sin cifrar.
- Cualquiera con acceso al equipo o a la red local podría capturar el tráfico.

**Medidas en un despliegue real.**

1. Servir todo por **HTTPS** con un certificado válido y redirigir HTTP a HTTPS.
2. Activar **HSTS** para que el navegador no vuelva a usar HTTP.
3. Validar el certificado del servidor en el cliente Python (`requests` lo hace por
   defecto; nunca usar `verify=False`).
4. Rotar la clave JWT y reducir la duración del token (hoy 1 hora).
5. No registrar tokens completos en bitácoras ni en evidencias: las pruebas ya los
   recortan a propósito.

**Conclusión.** En el laboratorio el riesgo se acepta y se documenta; en producción es
obligatorio HTTPS. Queda como riesgo residual medio en `matriz_riesgos.xlsx` (R-06).

## Resumen

| Amenaza | ¿Aplica hoy? | Motivo | Medida |
| --- | --- | --- | --- |
| CSRF | No | JWT en cabecera, sin cookies, cliente de consola | Análisis documentado; tokens CSRF si hubiera cookies |
| MITM | Solo en red real | HTTP local sin TLS | HTTPS, HSTS y validación de certificados en despliegue |

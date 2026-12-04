# 09 – Pruebas

Colección de Postman, matriz de pruebas y pruebas SOAP de MOTORED 360. Todo se ejecutó
contra el servicio real; las evidencias conservan la petición y la respuesta.

## Estado

Fase 8: colección de 40 peticiones, matriz de 55 casos y 12 pruebas SOAP con XML crudo,
todas conformes en el entorno local. Pendiente la confirmación del tester en Windows.

## Estructura

| Ruta | Contenido |
| --- | --- |
| `coleccion_postman.json` | Colección Postman v2.1 con REST, SOAP en XML crudo y fachada |
| `matriz_pruebas.xlsx` | Matriz de casos (rol, esperado, obtenido, estado) y matriz de roles |
| `pruebas_soap/` | XML de cada operación y `resultados.md` con las respuestas |
| `evidencias/` | Reservada para capturas del tester en Windows |

## Colección de Postman

1. Importar `coleccion_postman.json` en Postman.
2. Ajustar la variable `baseUrl` (por defecto `http://localhost/motored360`).
3. Ejecutar **Autenticación**: los tres login guardan `tokenAdmin`, `tokenVendedor` y
   `tokenTecnico` en variables de colección.
4. Ejecutar las carpetas en orden: REST, SOAP y Fachada.

La colección usa el token del rol adecuado en cada caso: las pruebas de 403 llevan el
token del rol que **no** tiene permiso. Los `SoapFault` responden HTTP 500 por diseño de
`SoapServer`; la prueba lo comprueba y además busca el `faultcode` esperado.

## Matriz de pruebas

`matriz_pruebas.xlsx` tiene tres hojas:

- **Matriz de pruebas:** 40 casos de la colección (`P-01` a `P-40`), 4 casos adicionales
  de autenticación (`A-01` a `A-04`), 4 de autorización (`A-05` a `A-08`) y 7 de inyección
  (`I-01` a `I-07`).
- **Resumen:** totales, conformes y porcentaje de cumplimiento.
- **Matriz de roles:** permisos por recurso y rol, con el archivo donde se aplican.

## Pruebas SOAP

`pruebas_soap/peticiones/` contiene un XML por operación. `pruebas_soap/resultados.md`
muestra la petición y la respuesta de cada caso, incluidos los `SoapFault` de
autenticación, autorización, recurso inexistente y validación.

## Cómo repetir las pruebas

```bash
# 1. Importar la base y los datos de prueba en MariaDB.
# 2. Con Apache y MariaDB encendidos, importar la colección en Postman.
# 3. Ejecutar Autenticación y luego el resto de carpetas.
```

Las credenciales de laboratorio están en `03_BASE_DATOS/README.md`.

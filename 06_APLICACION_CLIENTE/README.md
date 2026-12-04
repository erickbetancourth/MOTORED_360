# 06 – Aplicación cliente

Cliente de consola en Python que consume la API REST, el servicio SOAP (con `zeep`)
y la fachada de integración. Es el tercer lenguaje del sistema: demuestra interoperabilidad.

## Estado

Fase 7 cerrada con la versión `[0.7.0]`: menú de consola con login, consultas y
operaciones REST, operaciones SOAP con `zeep` y venta completa por la fachada,
con manejo legible de errores, verificada en Windows.

## Requisitos

- Python 3.10 o superior.
- XAMPP con Apache y MariaDB en marcha y la base `motored360` importada.
- Dependencias del cliente:

```bash
pip install -r requirements.txt
```

## Configuración

`configuracion/configuracion.json`:

```json
{
    "base": "http://localhost/motored360",
    "tiempo_espera": 15
}
```

`base` es la URL pública del proyecto, sin `/api`, `/soap` ni `/integracion`.
`tiempo_espera` son los segundos máximos de cada petición. No hay secretos en
este archivo: el cliente inicia sesión con usuario y contraseña en cada ejecución.

## Uso

```bash
cd 06_APLICACION_CLIENTE/codigo_fuente
python cliente.py
```

También se puede ejecutar desde la raíz del repositorio:

```bash
python 06_APLICACION_CLIENTE/codigo_fuente/cliente.py
```

El menú se organiza en cuatro bloques:

| Bloque | Opciones |
| --- | --- |
| Sesión | Iniciar y cerrar sesión; el token queda en memoria y se reenvía en cada petición |
| REST | Listar motos y clientes, disponibilidad, historial de compras, crear cliente y moto |
| SOAP (zeep) | Registrar, confirmar, cancelar y consultar ventas; citas de mantenimiento |
| Fachada | Venta completa, consulta de venta y mantenimientos por la fachada |

## Manejo de errores

- REST y fachada: se muestra el `{"error": "..."}` del servicio con su código HTTP.
- SOAP: `zeep` convierte el `SoapFault` en una excepción; el cliente muestra el
  `faultstring` y el código HTTP equivalente (`Client.Autenticacion` → 401,
  `Client.Autorizacion` → 403, `Client.NoEncontrado` → 404,
  `Client.Validacion` → 409, `Server.Interno` → 500).
- Si el WSDL no se puede cargar, el mensaje indica la URL que se intentó abrir.

## Notas de implementación

- El WSDL se carga desde `GET /motored360/soap/?wsdl`. El `soap:address` del
  contrato apunta a `localhost/motored360`; el cliente lo sustituye por la `base`
  configurada para que funcione también en otra ruta o puerto.
- El mismo `requests.Session` se usa para REST, SOAP y fachada, de modo que la
  cabecera `Authorization` viaja siempre con el token de la sesión.
- Las credenciales de laboratorio están en `03_BASE_DATOS/README.md`.

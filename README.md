# MOTORED 360

Plataforma interoperable de servicios web (REST y SOAP) para la gestión comercial y
posventa de motocicletas. Proyecto final integrador de Servicios Web, INTEP, semestre 6.

El sistema se compone de tres puertas de entrada sobre un único Apache y una única base
de datos MariaDB: una API REST, un servicio SOAP con WSDL y una fachada de integración;
un cliente de consola en Python consume las tres.

## Integrantes

| Integrante | Rol |
| --- | --- |
| _Heiller Stiven Tamayo Amortegui_ | SDD y logística |
| _Erick Betancourth Impatá_ | Construcción con agentes de IA |
| _Ana Catalina Salazar Romero_ | Pruebas |
| _Erika Dahiana García Giraldo_ | Documentación |
| _Carlos Mario Navas Canchano_ | Documentación |

## Requisitos

| Componente | Versión mínima |
| --- | --- |
| XAMPP | Apache con `mod_rewrite` y `AllowOverride All`, MariaDB, PHP 8.0 o superior |
| Composer | 2.x |
| Python | 3.10 o superior, con `requests` y `zeep` (solo para el cliente, fase 7) |
| Postman | Para las pruebas manuales |

Versiones verificadas en Windows (30 de noviembre de 2026): XAMPP con **PHP 8.5.12** y
**Composer 2.11.3**. La instalación se probó con esas versiones.

## Instalación

1. Clonar el repositorio dentro de `htdocs` con el nombre `motored360`:

   ```
   cd C:\xampp\htdocs
   git clone <url-del-repositorio> motored360
   ```

2. Instalar las dependencias de PHP (crea `vendor/`, que no se versiona):

   ```
   cd motored360
   composer install
   ```

   El `composer.lock` sí se versiona: fija las versiones exactas para que la instalación
   sea reproducible en cualquier máquina. Por eso se usa `composer install` y no
   `composer update`.

3. Crear la configuración local a partir del ejemplo y rellenar los valores reales:

   ```
   cp config.ejemplo.php config.php
   ```

   En `config.php` van el usuario y la contraseña de MariaDB y la clave JWT. Este archivo
   **no se versiona**: cada máquina tiene el suyo.

4. Arrancar Apache y MariaDB desde el panel de XAMPP e importar los scripts de
   `03_BASE_DATOS/` cuando existan (fase 2).

## Rutas públicas

| Ruta | Servicio |
| --- | --- |
| `/motored360/api/` | API REST (JSON) |
| `/motored360/soap/` | Servicio SOAP (XML) |
| `/motored360/integracion/` | Fachada con orquestador y adaptador |

El `.htaccess` de la raíz reescribe estas rutas hacia las carpetas del repositorio y
reenvía la cabecera `Authorization` a PHP.

## Estructura del repositorio

```
01_ANALISIS/              Planteamiento, requerimientos, casos de uso, diagrama SOA
02_DISENO/                Modelo ER, diccionario de datos, contratos, secuencias
03_BASE_DATOS/            motored360.sql y datos_prueba.sql
04_API_REST/              API REST de usuarios, motos y clientes
05_API_SOAP/              Servicio SOAP de ventas y mantenimiento con su WSDL
06_APLICACION_CLIENTE/    Cliente de consola en Python
07_SEGURIDAD/             Matriz de riesgos y evidencias de pruebas de seguridad
08_INTEGRACION/           Fachada, adaptador y orquestador
09_PRUEBAS/               Colección Postman, matrices y evidencias
10_BITACORA/              Bitácora individual, grupal y actas
docs/SDD.md               Documento de diseño de software (fuente de verdad técnica)
```

La documentación de gobierno está en `AGENTS.md` (reglas para agentes de IA),
`TODO.md` (tareas por fase) y `CHANGELOG.md` (historial de versiones).

## Estado

Fase en curso: **0 – Gobierno y andamiaje**. Las siguientes fases se detallan en
`TODO.md` y en la sección 14 de `docs/SDD.md`.

## Convención de commits

- Mensajes en español y en imperativo: `Agrega`, `Corrige`, `Documenta`, `Renombra`.
- Primera línea corta (máximo 72 caracteres) y sin punto final.
- Opcional: prefijo del módulo entre corchetes, por ejemplo `[motos]` o `[docs]`.
- Un commit, un cambio con sentido. Si hay que explicar el porqué, se añade en el cuerpo.
- Nunca se commitea `config.php` ni `vendor/`.

Ejemplos reales del proyecto:

```
Agrega endpoint de disponibilidad de motos
Corrige validación de documento duplicado
Documenta la matriz de roles en el README
```

Cada integrante commitea su propio trabajo (código, documentos, pruebas o bitácora) para
que el historial refleje las contribuciones.

## Diferencias entre Windows y Linux

| Aspecto | Windows (XAMPP) | Linux |
| --- | --- | --- |
| Carpeta de trabajo | `C:\xampp\htdocs\motored360` | `htdocs` de la instalación de Apache (`/opt/lampp/htdocs` o `/var/www/html`) |
| Arranque de servicios | Panel de control de XAMPP | `sudo /opt/lampp/lampp start` o `systemctl start apache2 mariadb` |
| Rutas del `.htaccess` | Relativas, sin cambios | Relativas, sin cambios |

La URL pública es la misma en ambos entornos: `http://localhost/motored360/api/`.

**Alcance de la verificación:** la validación funcional (Apache, MariaDB, las tres rutas y
las pruebas de Postman) se hace **solo en Windows con XAMPP**. Linux es únicamente el
entorno de construcción y de corrección: los cambios se versionan allí y el equipo los
vuelve a probar en Windows. Por eso la columna de Linux es informativa y no está verificada.

## Uso de inteligencia artificial

El equipo usa agentes de IA para construir el código y apoyar la documentación; las
decisiones técnicas y éticas se justifican en el informe de decisiones de seguridad y en
las reflexiones individuales (RA4).

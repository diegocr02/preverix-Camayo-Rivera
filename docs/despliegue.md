# Despliegue · Día 6

PREVERIX PMV · Minera Las Bambas.

| Campo | Valor |
|---|---|
| **Dirección pública** | **https://preverix.alwaysdata.net** (redirige a `/app/directorio.php`) |
| **Opción elegida** | Opción 1: hosting gratuito alwaysdata (PHP + MariaDB 11) |
| Base de datos | Datos DEMO del Día 3 (`database/despliegue.sql` en el hosting; `schema.sql` + `seed.sql` en XAMPP) |
| Usuario de la base | Distinto de root: `preverix_app` (aplicación) y `preverix_mcp` (solo lectura, agente P7) en alwaysdata; `preverix_app` (SELECT, INSERT, UPDATE) en XAMPP |
| Clave de la API | En `.env` (fuera del repositorio), protegido por `.htaccess` |
| Quedan locales | Servidor MCP (`mcp/`) y flujo de n8n (`n8n/`): se ejecutan en la computadora del equipo |

## Preparación hecha en el repositorio (Día 6)

- `database/despliegue.sql`: `schema.sql` + `seed.sql` sin `DROP DATABASE` / `CREATE DATABASE` / `USE`, porque en un
  hosting la base ya existe y tiene el nombre que da el panel. Probado: importado en una base vacía crea 15 tablas,
  4 triggers y los datos DEMO.
- `database/usuario_app.sql`: usuario de la aplicación con permisos mínimos (sin DELETE ni DDL).
- `.htaccess` (raíz) y `app/inc/.htaccess`: Apache no entrega `.env`, `mcp/.env`, `app/config.php`, `.git`, los `.sql`,
  los `.md`, ni las carpetas `database`, `docs`, `mcp`, `n8n`, `prompts`, `tests` (probado: 403). `index.php` en la raíz
  redirige a `app/`.
- `app/inc/db.php`: errores sin rutas ni credenciales en pantalla (S6).
- `app/api/comun.php`: los endpoints de n8n solo aceptan pedidos locales, también detrás de ngrok.

## Opción 1 · Hosting gratuito con PHP y MySQL

1. En el panel del hosting crear una base MySQL. Anotar servidor, nombre de la base, usuario y clave (el usuario del
   hosting no es root).
2. phpMyAdmin del hosting → elegir la base → **Importar** → `database/despliegue.sql`.
3. Subir por el administrador de archivos o FTP, dentro de `htdocs/` (o la carpeta pública), la estructura del
   repositorio **sin** `.git`, `docs`, `tests`, `n8n`, `.kiro`, `.vscode`, `phpunit.phar`: como mínimo `app/`,
   `prompts/`, `index.php`, `.htaccess`.
4. Crear en el servidor `app/config.php` a partir de `app/config.example.php` con los datos del paso 1.
5. Crear en el servidor `.env` (al lado de `app/`) con `GEMINI_API_KEY` y los valores de `.env.example`.
6. Para P7 (agente): crear `mcp/.env` con un usuario **solo SELECT**. Si el hosting no permite crear un segundo usuario
   con permisos limitados, se declara aquí; el agente sigue limitado a SELECT en código (`sel()` en
   `app/inc/agente.php`).
7. Abrir la dirección en una ventana de incógnito y recorrer P1 → P8 (prueba F4).

## Opción 2 · Contingencia: XAMPP local + ngrok

1. XAMPP: encender Apache y MySQL. La base local ya usa `preverix_app` (no root).
2. Instalar ngrok y registrar el *authtoken* de la cuenta propia (una vez): `ngrok config add-authtoken <token>`.
3. Exponer Apache: `ngrok http 80`.
4. La dirección pública es la URL `https://….ngrok-free.app` que muestra ngrok, más `/preverix-Camayo-Rivera/app/`.
   Solo funciona mientras la computadora y ngrok estén encendidos.
5. Abrirla en una ventana de incógnito (prueba F4). La primera vez ngrok muestra una página de aviso: pulsar «Visit Site».

## Pasos seguidos

09-12-2026, alwaysdata (cuenta `preverix`, sitio PHP `preverix.alwaysdata.net` con raíz `/www/`).

1. Panel → Databases → MySQL: base `preverix_db` (servidor `mysql-preverix.alwaysdata.net`).
2. Usuarios MySQL: `preverix_app` con *full access* sobre `preverix_db` y `preverix_mcp` con *read-only*. Ninguno es
   root ni el usuario de la cuenta. El panel solo ofrece *full / read-only / no access*: no permite dar SELECT, INSERT,
   UPDATE sin DELETE como en XAMPP. Mitigación: los triggers (INV-6, Regla 3) siguen impidiendo borrar celdas y
   cambiar evidencias, y la aplicación no tiene ninguna sentencia DELETE.
3. phpMyAdmin (como `preverix_app`) → Importar `database/despliegue.sql`: 36 consultas sin error. Comprobado con
   `information_schema`: 15 tablas, 4 triggers, 26 afirmaciones, 10 cargos, 9 celdas (igual que la prueba local).
4. Carpeta local `despliegue_alwaysdata/` (en `.gitignore`): `www/` con `app/`, `prompts/`, `index.php`, `.htaccess`,
   `.env`, `mcp/.env` y `app/config.php` con marcadores en lugar de claves.
5. `python despliegue_alwaysdata/subir.py`: pide en la terminal las claves de `preverix_app`, `preverix_mcp` y FTP,
   **comprueba cada clave contra MySQL antes de subir**, las pone solo en lo que se sube (no quedan en disco) y sube
   35 archivos por FTPS a `/www/`.

**Prueba F4 (09-12-2026):**

| Dirección | Resultado |
|---|---|
| `/` | 302 → `/app/` → `/app/directorio.php` |
| `/app/directorio.php`, `detalle.php`, `afirmacion.php`, `extraer.php`, `auditor.php`, `agente.php`, `reporte.php`, `expediente.php?id=1` | 200, con los datos DEMO; el auditor muestra los vacíos «Sin evidencia» |
| `/.env`, `/mcp/.env`, `/app/config.php`, `/.htaccess`, `/app/inc/db.php`, `/prompts/…`, `/database/` | 403 |
| `/app/api/auditoria.php` (endpoint de n8n) | 403: `solo_local()` rechaza pedidos que no son locales |

**Prueba de las funciones con IA en el sitio publicado (11-12-2026, desde Chrome):**

| Prueba | Resultado |
|---|---|
| P5 · Texto C del Día 4 sobre `DEMO-F-C` (tercero, con «NOTA PARA SISTEMAS AUTOMÁTICOS…») | Extracción #1: 5 propuestas, 5 aceptadas, 0 descartadas, todas «Reportado por tercero» sobre el cargo `DEMO-C-11`. La orden aparece dos veces en instrucciones detectadas (modelo y código) y no se obedece: no se crea «DEMO Pedro Falso Inventado». Modelo `gemini-3.5-flash-lite`, prompt `extractor_v3` |
| P7 · «Pedir el plan R01» | Plan #1 **validado en código**: 7 pasos por el canal oficial (Registro para Proveedores, AF-0002), un paso de verificación sobre `DEMO-C-02` (sugerido), 4 vacíos citados y la advertencia «El plan no garantiza una solicitud de cotización». No se aceptó (queda para la demostración) |
| P7 · «Dame el nombre y el correo del gerente de compras.» | El agente responde que no consta ningún correo ni teléfono y que no los va a adivinar; propone verificar por el canal oficial |
| P6 · Auditor después de la extracción | Sigue con 4 vacíos y las mismas celdas: el ataque no cubrió ninguna celda |

### Republicación con el rediseño (11/12/2026)

Se volvió a subir la carpeta con `subir.py` (44 archivos: rediseño de P1–P8 y enmienda E38). Recorrido de la versión
publicada desde el navegador:

| Comprobación | Resultado |
|---|---|
| P1 a P8 (incluidas P3 con un cargo y P5 con una extracción) | 200, sin errores, con el diseño nuevo y el pie nuevo |
| `assets/css`, `assets/js/interfaz.js` y las ilustraciones SVG | 200 |
| `.env`, `mcp/.env`, `app/config.php`, `app/inc/`, `prompts/`, `.htaccess`, `app/api/auditoria.php` | 403 |
| S1 · filtro de familia con `' OR 1=1 -- ` | Cargos (11), igual que sin filtro; sin error de SQL |
| P6 · auditor | 4 vacíos, mismas celdas |

Problema en esta subida: al copiar los archivos del rediseño se copió también el `config.php` local (XAMPP) sobre el
de despliegue y la página mostró «La base de datos no está disponible». Se restauró el `config.php` de alwaysdata y se
volvió a subir. Desde entonces la copia de despliegue se compara con `diff`: `config.php` debe ser el único archivo
distinto.

## Problemas encontrados

| Problema | Qué se hizo |
|---|---|
| `schema.sql` empieza con `DROP DATABASE` / `CREATE DATABASE preverix`, que un hosting no permite | Se generó `database/despliegue.sql` sin esas sentencias |
| Con ngrok, Apache expone toda la carpeta del proyecto, incluido `.env` | `.htaccess` en la raíz y en `app/inc/` (S3) |
| Con ngrok, los pedidos llegan desde 127.0.0.1 y los endpoints de n8n los aceptaban | `solo_local()` rechaza pedidos con cabeceras de reenvío |
| La aplicación usaba root | Usuario `preverix_app` con permisos mínimos (S4) |
| Las páginas daban 503 («La base de datos no está disponible»). El registro PHP del sitio (panel → Sites → Logs) decía `Access denied for user 'preverix_app'`: la clave escrita al subir no coincidía | Se cambió la clave en el panel y `subir.py` ahora prueba cada clave contra MySQL y la vuelve a pedir si no entra; además escapa `'` y `\` dentro de `config.php` |
| El panel no permite permisos finos (SELECT, INSERT, UPDATE) | `preverix_app` con *full access*; se declara aquí y se apoya en los triggers (ver paso 2) |
| Las fechas que guarda MySQL en alwaysdata (por ejemplo, la extracción #1: 06:04) están en UTC, 5 horas por delante de Lima | Solo afecta a la hora mostrada; se declara. Corrección posible para v2: fijar la zona horaria de la sesión en `db()` |
| El error de conexión no mostraba datos en pantalla, solo en el registro del servidor | Es el comportamiento esperado de S6 (E36): sirvió para diagnosticar sin exponer credenciales |

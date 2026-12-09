# Despliegue · Día 6

PREVERIX PMV · Minera Las Bambas.

| Campo | Valor |
|---|---|
| **Dirección pública** | `PENDIENTE: pegar aquí la dirección cuando esté publicada` |
| **Opción elegida** | `PENDIENTE: Opción 1 (hosting gratuito del curso) u Opción 2 (XAMPP + ngrok)` |
| Base de datos | Datos DEMO del Día 3 (`database/despliegue.sql` en el hosting; `schema.sql` + `seed.sql` en XAMPP) |
| Usuario de la base | Distinto de root: el del panel del hosting, o `preverix_app` (SELECT, INSERT, UPDATE) en XAMPP |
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

`PENDIENTE: anotar aquí lo que se hizo realmente (fecha, hosting, comandos), con la dirección y la prueba F4.`

## Problemas encontrados

| Problema | Qué se hizo |
|---|---|
| `schema.sql` empieza con `DROP DATABASE` / `CREATE DATABASE preverix`, que un hosting no permite | Se generó `database/despliegue.sql` sin esas sentencias |
| Con ngrok, Apache expone toda la carpeta del proyecto, incluido `.env` | `.htaccess` en la raíz y en `app/inc/` (S3) |
| Con ngrok, los pedidos llegan desde 127.0.0.1 y los endpoints de n8n los aceptaban | `solo_local()` rechaza pedidos con cabeceras de reenvío |
| La aplicación usaba root | Usuario `preverix_app` con permisos mínimos (S4) |
| `PENDIENTE: problemas del despliegue real` | |

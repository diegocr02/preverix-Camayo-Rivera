# PREVERIX — Especificación del PMV

«Mejor prever que corregir» · Reto PREVERIX, Día 2: especificar y diseñar

**Autor:** Camayo Rivera Diego (trabajo individual)
Inteligencia Artificial, VI ciclo · Universidad Nacional de Cañete · 2026-II

## El PMV en cinco líneas

1. PREVERIX ayuda a la persona de ventas de un fabricante de rejillas, plataformas y tuberías de fibra de vidrio (FRP/PRFV) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Cada dato se guarda como una afirmación con fuente oficial fechada, estado de evidencia y vigencia; nada se guarda sin fuente y nada se sobrescribe.
3. Un extractor con Gemini propone afirmaciones a partir del texto de una fuente; un auditor señala las celdas de la matriz sin evidencia o con evidencia vencida.
4. Un agente estratega, que lee los datos mediante un servidor MCP de solo lectura, propone un plan R01 de hasta cinco pasos que cita la evidencia de cada paso.
5. El objetivo es R00 (cargo o canal de proveedores identificado con fuente) y R01 (primera RFQ recibida por la vía formal).

## Documentos del repositorio

| Documento | Enlace |
|---|---|
| D0 corregido | [docs/D0.pdf](docs/D0.pdf) |
| Steering: producto | [.kiro/steering/product.md](.kiro/steering/product.md) |
| Steering: tecnología | [.kiro/steering/tech.md](.kiro/steering/tech.md) |
| Steering: estructura | [.kiro/steering/structure.md](.kiro/steering/structure.md) |
| Steering: reglas e invariantes | [.kiro/steering/reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| ADR-001 · Dónde se cumple INV-1 | [docs/adr/ADR-001-inv1-cumplimiento.md](docs/adr/ADR-001-inv1-cumplimiento.md) |
| ADR-002 · Historial sin sobrescribir | [docs/adr/ADR-002-historial-versiones.md](docs/adr/ADR-002-historial-versiones.md) |
| Validación | [docs/validacion.md](docs/validacion.md) |

## Día 3 · Base de evidencias y aplicación núcleo

| Archivo | Contenido |
|---|---|
| [database/schema.sql](database/schema.sql) | 9 tablas; INV-1 a INV-6 e INV-8 con NOT NULL, FK, ENUM, CHECK y triggers |
| [database/seed.sql](database/seed.sql) | Datos semilla: organización y 3 fuentes oficiales reales; el resto simulado (DEMO-) |
| [app/](app/) | Aplicación PHP: P1 Ficha de expediente, P2 Directorio, P3 Detalle con evidencia, P4 Registrar o corregir afirmación |
| [docs/bitacora-dia3.md](docs/bitacora-dia3.md) | Prompts, explicaciones, tareas, enmiendas al diseño y fuentes oficiales |

### Instalación (XAMPP)

1. Inicia **Apache** y **MySQL** en el panel de XAMPP.
2. Importa la base, en este orden (phpMyAdmin → Importar, o consola):
   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\seed.sql
   ```
   `schema.sql` crea (y reemplaza) la base `preverix`.
3. Copia la configuración y completa tus credenciales locales (`app/config.php` está en `.gitignore`):
   ```
   copy app\config.example.php app\config.php
   ```
   En XAMPP por defecto: usuario `root`, contraseña vacía.
4. Publica la carpeta `app` en Apache con un enlace (no requiere administrador):
   ```
   cmd /c mklink /J C:\xampp\htdocs\preverix "<ruta del repositorio>\app"
   ```
   o copia la carpeta `app` a `C:\xampp\htdocs\preverix`.
5. Abre **http://localhost/preverix/**.

Alternativa sin Apache: `C:\xampp\php\php.exe -S localhost:8085 -t app` y abre http://localhost:8085.

Para volver a los datos iniciales, importa de nuevo `schema.sql` y `seed.sql`.

## Día 4 · Motor de IA

La IA propone y el código decide: el extractor (Gemini, JSON con esquema) propone afirmaciones y el verificador en código
(VR-1 a VR-8, sin IA) decide qué entra y con qué estado.

| Archivo | Contenido |
|---|---|
| [prompts/extractor_v1.md](prompts/extractor_v1.md) | Prompt del extractor, versionado, con encabezado |
| [app/inc/ia.php](app/inc/ia.php) | Llamada a Gemini (o Groq como contingencia) con un solo reintento |
| [app/inc/verificador.php](app/inc/verificador.php) | Las 8 reglas VR, una función por regla |
| [app/extraer.php](app/extraer.php) | P5 · Extraer afirmaciones: aceptadas con su estado y descartadas con su motivo |
| [mcp/](mcp/) | Servidor MCP de solo lectura (`buscar_cargos`, `ver_afirmaciones`) |
| [docs/textos-prueba-dia4.md](docs/textos-prueba-dia4.md) | Textos A, B y C (simulados) |
| [docs/pruebas-dia4.md](docs/pruebas-dia4.md) · [docs/bitacora-dia4.md](docs/bitacora-dia4.md) | Pruebas E1–E5 y bitácora |

### Instalación del Día 4

1. Base: si ya tienes la base del Día 3, aplica la migración (no borra datos):
   ```
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\migracion_dia4.sql
   ```
   En una instalación nueva basta con `schema.sql` y `seed.sql`, que ya la incluyen.
2. Clave de la IA: copia `.env.example` como `.env` (raíz del repositorio) y completa `GEMINI_API_KEY`.
   `.env` está en `.gitignore`.
3. Servidor MCP: sigue [mcp/README.md](mcp/README.md) (usuario `preverix_mcp` con solo SELECT, `mcp/.env` y Visual Studio Code).
4. Abre **P5 · Extraer afirmaciones**, elige la fuente `DEMO-F-A`, `DEMO-F-B` o `DEMO-F-C` y pega el texto.

## Stack

PHP y MySQL sobre XAMPP · HTML, CSS y JavaScript sin frameworks · API de Gemini (JSON) · servidor MCP en Python de solo lectura · n8n · diagramas en Mermaid. Las claves de API van en `.env`, que está excluido por `.gitignore`.

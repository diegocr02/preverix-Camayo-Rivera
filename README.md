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

## Stack

PHP y MySQL sobre XAMPP · HTML, CSS y JavaScript sin frameworks · API de Gemini (JSON) · servidor MCP en Python de solo lectura · n8n · diagramas en Mermaid. Las claves de API van en `.env`, que está excluido por `.gitignore`.

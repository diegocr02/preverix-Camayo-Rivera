# Bitácora · Día 3 · Base de evidencias y aplicación núcleo

**Autor:** Camayo Rivera Diego · Reto PREVERIX · Inteligencia Artificial, VI ciclo · UNDC · 2026-II
**Fecha:** 2026-12-06

Producto del día: `database/schema.sql`, `database/seed.sql` y la aplicación PHP de cuatro pantallas en `app/`
(P1 Ficha de expediente, P2 Directorio, P3 Detalle con evidencia, P4 Registrar o corregir afirmación).

---

## A. Prompts

Herramienta usada: **Claude Code (agente de código, modelo Claude Opus 5.5)**, dentro de la carpeta del repositorio.

| # | Prompt (texto literal) | Qué produjo |
|---|---|---|
| 1 | «@"Reto PREVERIX - Documento 3 - Dia 3 Base de evidencias y aplicacion.docx" de eso tengo que hacer eso» | El agente leyó el Documento 3, `design.md`, `tasks.md`, los steering y el D0, y planificó el trabajo del día. |
| 2 | Prompt base del esquema (Documento 3, §6): «Lee .kiro/specs/preverix-pmv/design.md y .kiro/steering/reglas-preverix.md. Genera database/schema.sql para MySQL sobre XAMPP con las nueve entidades del diseño. Haz cumplir en la base, con restricciones, los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8, con estos mecanismos: [tabla de la sección 3.1]. No agregues tablas ni campos que no estén en el diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás y espera mi confirmación.» | `database/schema.sql` (9 tablas, CHECK, ENUM, FK y 4 triggers). |
| 3 | Datos semilla: «Genera database/seed.sql con los mínimos de la sección 3.2 y la regla de la sección 3.3. Los datos reales de la organización salen solo de www.lasbambas.com, con enlace y fecha de consulta; no inventes datos reales.» | `database/seed.sql`; las 3 fuentes oficiales se consultaron en lasbambas.com (bloque E). |
| 4 | Aplicación, una pantalla por prompt: «Construye P1/P2/P3/P4 según la sección 4 del Documento 3, con PDO y sentencias preparadas, credenciales en config.php fuera del repositorio y sin frameworks. Al terminar indica en qué líneas se hace cumplir cada invariante.» | `app/expediente.php`, `app/directorio.php`, `app/detalle.php`, `app/afirmacion.php`. |
| 5 | Revisión: «Intenta romper cada invariante con INSERT, UPDATE y DELETE directos y por el formulario, e informa el resultado.» | Resultados en la tabla de pruebas al final de esta bitácora. |

> Nota: el agente trabajó desde el prompt 1 siguiendo las secciones 3.1, 3.2 y 4 del Documento 3; los prompts 2–5 son el texto de las instrucciones que siguió en cada etapa.

---

## B. Tres explicaciones

### B.1 · `afirmaciones.fuente_id` (INV-1) — `database/schema.sql`

```sql
fuente_id INT NOT NULL,                                   -- INV-1
CONSTRAINT fk_af_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT,
```

**Qué hace:** con esto la base no me deja guardar una afirmación si no le pongo de qué fuente salió. El `NOT NULL`
hace que el campo no pueda quedar vacío, y la clave foránea revisa que la fuente de verdad exista en la tabla
`fuentes`; si pongo un número de fuente que no existe, también da error. Lo probé en phpMyAdmin con un `INSERT`
sin fuente y MySQL lo rechazó, así que no depende solo del formulario. Además, `ON DELETE RESTRICT` no deja borrar
una fuente que todavía respalda afirmaciones. **Invariante:** INV-1, una afirmación sin fuente no se guarda.

### B.2 · Corrección sin sobrescribir (INV-6) — `app/afirmacion.php` + trigger `trg_af_before_update`

```php
q('INSERT INTO afirmaciones (..., version, version_anterior_id) VALUES (..., ?, ?)',
  [..., (int)$anterior['version'] + 1, (int)$anterior['id']]);
q("UPDATE afirmaciones SET es_historico = 1, vigencia = 'Histórico' WHERE id = ?", [(int)$anterior['id']]);
```

**Qué hace:** cuando corrijo una afirmación en P4, el sistema no cambia el dato viejo. Primero crea una fila nueva con
la versión siguiente (si era la 1, ahora es la 2) y guarda cuál era la anterior. Después marca la vieja como
«histórica», para que siga ahí y se vea en el historial de P3. Las dos cosas van juntas en una transacción: si una
falla, no se guarda ninguna. Y si alguien intenta hacer un `UPDATE` del valor o un `DELETE` directo en la base, el
trigger lo bloquea con un mensaje de error. **Invariante:** INV-6, una corrección no sobrescribe, crea una versión nueva.

### B.3 · Registros simulados con DEMO- (INV-8 y regla 3.3) — `database/schema.sql`

```sql
CONSTRAINT chk_demo CHECK (es_simulada = 1 AND codigo LIKE 'DEMO-%')          -- personas
...
IF v_sujeto_sim = 1 AND v_fuente_sim = 0 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: una afirmación sobre un registro simulado debe apuntar a una fuente simulada (DEMO-)';
```

**Qué hace:** el `CHECK` obliga a que toda persona que se guarde sea simulada y tenga un código que empiece por
`DEMO-`; si intento meter una persona con otro código, la base da error. Por eso en la base no hay personas reales,
y la tabla tampoco tiene campos de correo ni de teléfono. La segunda parte está en el trigger: antes de guardar una
afirmación revisa si es sobre algo inventado (una persona o un cargo DEMO-) y si la fuente es real. Si es así, la
rechaza, porque no se puede decir que un dato inventado salió de la página oficial de Las Bambas.
**Invariante:** INV-8 y la regla de datos simulados (§3.3).

---

## C. Tareas (`tasks.md`)

| Tarea | Estado | Nota |
|---|---|---|
| 0.1 Estructura y conexión PDO | **Hecha hoy** | En `app/inc/db.php`; carpetas según el Documento 3 (enmienda E1). |
| 0.2 Schema DDL completo | **Hecha hoy** | `database/schema.sql`. |
| 0.3 Triggers de protección | **Hecha hoy** | Dentro de `schema.sql` (no en `triggers.sql` aparte: se importa un solo archivo). Se agregó un trigger `BEFORE INSERT`. |
| 0.4 Bloqueo de correos y teléfonos | **Hecha hoy** | `contiene_dato_personal()` en `app/inc/util.php`. |
| 0.5 Pruebas unitarias de validar | Pendiente | Se verificó a mano; sin framework de pruebas. |
| 1.1 / 1.2 Expediente y matriz 3×3 | **Hecha hoy** | Al crear un expediente se generan sus 9 celdas en la misma transacción. Formularios PHP, no API REST (enmienda E9). |
| 1.3 Vista P1 | **Hecha hoy** | `app/expediente.php`; la matriz se muestra, la edición de celdas queda pendiente. |
| 2.1 / 2.2 Alta de fuentes, cargos, personas y vínculos | Pendiente | Hoy se cargan por `seed.sql`; las pantallas de alta no son parte de las 4 pantallas del Día 3. |
| 2.3 Alta y versionado de afirmaciones | **Hecha hoy** | `app/afirmacion.php` (P4). |
| 2.4 Pruebas unitarias de afirmaciones | Pendiente | Cubiertas hoy por las pruebas en vivo V1 y V4. |
| 3.1 `EstadoEvidencia::recalcular()` | Pendiente | El estado se elige en P4; el recálculo automático se hará con el extractor (Día 4). |
| 3.3 Vista de evidencias | Hecha parcialmente | Repartida en P3 (detalle) y P4 (registro/corrección). |
| 4.1 / 4.2 Directorio | **Hecha hoy** | `app/directorio.php` (P2) con filtros por familia, nivel, estado y vigencia. |
| 5.x Extractor, 6.x Auditor, 7.x MCP, 8.x Estratega | Pendientes | Corresponden a los Días 4 y siguientes. |
| 9.x Acciones, plan R01 y reporte | Pendiente | Hoy solo se siembran las 6 acciones del plan R01 en «pendiente». |
| Uso de `.env` para credenciales | Descartada para la BD | Se usa `app/config.php` (en `.gitignore`), como pide el Documento 3; `.env` queda para la clave de Gemini. |

---

## D. Enmiendas al diseño (`design.md`)

| # | Qué decía | Qué dice ahora | Por qué |
|---|---|---|---|
| E1 | Carpetas `sql/`, `views/`, `public/`, `includes/`, `api/` | `database/` (schema y seed) y `app/` (aplicación PHP, `app/inc/` para utilidades) | Es la estructura que exige el Documento 3, §2. |
| E2 | `cargos` sin código | `cargos.codigo` + `es_simulado` con CHECK DEMO- | §3.3: todo cargo que no proviene de una fuente oficial real lleva DEMO-. Las páginas oficiales consultadas no publican cargos de compras ni mantenimiento. |
| E3 | `fuentes` sin código ni título | `fuentes.codigo`, `es_simulada`, `titulo` y CHECK `fecha_dato <= fecha_consulta` | §3.2 pide 3 fuentes simuladas con DEMO-; el título es el que se muestra en P3. |
| E4 | `personas`: CHECK `es_simulada = 0 OR codigo LIKE 'DEMO-%'` | CHECK `es_simulada = 1 AND codigo LIKE 'DEMO-%'` | §3.3 del Documento 3: ninguna persona real entra a la base. |
| E5 | `vinculos` sin código | `vinculos.codigo` con CHECK DEMO- | Un vínculo une personas simuladas: también es un registro simulado (INV-8). |
| E6 | `expedientes` sin cliente, país ni objetivo | `cliente`, `pais`, `objetivo` NOT NULL + CHECK de texto no vacío | P1 exige validar cliente, país, oferta y objetivo, también en la base. |
| E7 | `afirmaciones.sujeto_tipo` VARCHAR; triggers solo de UPDATE/DELETE | `sujeto_tipo` ENUM; UNIQUE(`codigo`,`version`) y UNIQUE(`version_anterior_id`); CHECK de versión; trigger `BEFORE INSERT` | El trigger comprueba que el sujeto exista, que un dato simulado no se apoye en una fuente real y que una versión nueva continúe a la vigente (INV-6, INV-8). |
| E8 | `acciones.paso` de 1 a 5 | `paso` de 1 a 6, con columnas `hito` y `descripcion` | §3.2 pide 6 hitos del plan R01 (registro, categoría, interlocutor, presentación, evaluación, solicitud de cotización). El límite de 5 pasos sigue aplicando a lo que proponga el estratega. |
| E9 | Endpoints REST en `api/` y versión nueva del expediente al editar | Formularios PHP del lado del servidor; el expediente se edita en su fila y aumenta `version` | Las 4 pantallas del Día 3 no necesitan API; INV-6 se aplica a las afirmaciones, que es donde lo exige el Documento 3. |
| E10 | Pantallas P1–P6 (P2 registro, P3 directorio…) | P1 Ficha, P2 Directorio, P3 Detalle con evidencia, P4 Registrar o corregir afirmación | Numeración del Documento 3, §4. El extractor, el auditor y el plan pasan a P5–P7. |

Las enmiendas quedan registradas también en `design.md`, sección 6.

---

## E. Fuentes oficiales

Consultadas el **2026-12-06** en el sitio oficial del cliente. Ninguna página muestra la fecha del dato, por eso
`fecha_dato` queda vacía y las afirmaciones tienen «Vigencia pendiente» (D0, ambigüedad 2).

| Código | Enlace | Fecha de consulta | Dato que se tomó |
|---|---|---|---|
| FU-001 | https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas | 2026-12-06 | Ubicación (distritos de Challhuahuacho, Tambobamba y Coyllurqui, provincia de Cotabambas, y Progreso, provincia de Grau, región Apurímac) y yacimientos (Ferrobamba, Chalcobamba y Sulfobamba). AF-0001, AF-0004. |
| FU-002 | https://www.lasbambas.com/proveedores-registro-de-proveedores | 2026-12-06 | Canal de proveedores: formulario «Registro para Proveedores» con homologación; exige casilla electrónica genérica y RUC. Nombre «Minera Las Bambas». AF-0002, AF-0005, AF-0006. |
| FU-003 | https://www.lasbambas.com/seccion-acerca-de-las-bambas-sobre-mmg | 2026-12-06 | Operador MMG (sede en Melbourne; accionista mayoritario China Minmetals Corporation). AF-0003. |

Organización: razón social registrada como **«Minera Las Bambas»**, tal como la nombra FU-002; las páginas
consultadas no muestran la forma societaria completa. Nombre comercial y alias «Las Bambas» (sitio en español y en
inglés, `/en`); dominio oficial `lasbambas.com`.

---

## Pruebas en vivo (resultado al cierre)

| Prueba | Resultado |
|---|---|
| V1 | P4 impide guardar sin fuente (validación en el navegador y mensaje del servidor «INV-1: una afirmación sin fuente no se guarda»). En phpMyAdmin: `Column 'fuente_id' cannot be null` / `Field 'fuente_id' doesn't have a default value`. El directorio no cambia. |
| V2 | P3 de `DEMO-C-05` muestra «Senior Materials Buyer» (inglés) y «Comprador sénior de materiales» en campos separados. |
| V3 | P2 con «Solo cargos sin titular y personas sin cargo»: 4 cargos sin titular y 2 personas sin cargo, sin errores. |
| V4 | Corregir `DEMO-AF-0007` crea la versión 2 vigente y deja la versión 1 como histórica (historial visible en P3). |
| V5 | En P2, «Superintendente de Abastecimiento» muestra «Confirmado por el cliente» (insignia sólida) junto a «≈ Sugerido por PREVERIX · no es un hecho» (borde punteado, cursiva). Todo registro DEMO- lleva «Simulado». |
| Extra | `UPDATE` del valor → «INV-6: una afirmación no se actualiza»; `DELETE` → «INV-6: las afirmaciones no se borran»; persona sin DEMO- → `chk_demo` falla; fuente sin fecha de consulta → error; estado fuera del ENUM → error; dato simulado con fuente real → error INV-8. |

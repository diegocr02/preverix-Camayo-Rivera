# Validación de la especificación — PREVERIX PMV (Día 2)

Archivos validados: `.kiro/steering/*.md`, `.kiro/specs/preverix-pmv/requirements.md`, `design.md` y `tasks.md`.

---

## A. Del D0 a la especificación

| # | Requisito del D0 (sección E) | Base en el D0 | Identificador en requirements.md |
|---|---|---|---|
| 1 | Cuando se registre un cargo, el sistema debe guardar el título exactamente como aparece en la fuente. | Regla 2 | R-01 |
| 2 | Cuando una consulta no devuelva resultados, el sistema debe registrarla como «sin resultados» sin eliminar la celda. | Regla 3 | R-02 |
| 3 | Cuando se agote el presupuesto de llamadas, el sistema debe publicar un resultado parcial y declarar la causa. | Regla 6 | R-03 |
| 4 | Cuando dos fuentes de dominios distintos coincidan, el sistema debe marcar el dato «Corroborado por fuentes independientes». | Estado | R-04 |
| 5 | Cuando dos fuentes se contradigan, el sistema debe marcar el dato «Pendiente o en conflicto». | Estado | R-05 |
| 6 | Cuando se guarde una fuente, el sistema debe exigir la fecha de consulta y guardarla aparte de la fecha del dato. | Vigencia | R-06 |
| 7 | Cuando se intente guardar un correo o teléfono personal, el sistema debe bloquearlo. | Datos | R-07 |
| 8 | Cuando el estratega genere el plan R01, el sistema debe citar la afirmación que respalda cada paso. | Libre | R-08 |

Corrección aplicada respecto al D0: en el requisito 2 el texto mostrado pasa a ser «Sin resultados en esta consulta» (ambigüedad 8 del D0); en el requisito 6 se explicita que la fecha del dato es opcional (INV-4).

---

## B. Trazabilidad de invariantes

| Invariante | Requisito que lo cubre | Elemento de design.md que lo hace cumplir |
|---|---|---|
| INV-1 · Una afirmación sin fuente no se guarda | R-16 (criterio 1), R-11 (criterio 1) | `afirmaciones.fuente_id NOT NULL` + FK `fk_af_fuente ON DELETE RESTRICT` (§2.3); ADR-001 |
| INV-2 · Título original; idioma y traducción aparte | R-01 (criterios 1 y 2) | Campos `cargos.titulo_original`, `cargos.idioma_titulo`, `cargos.titulo_traduccion` (§2.1) |
| INV-3 · Cargo, persona y vínculo distintos | R-17 (criterios 1 y 2), R-14 (criterio 1) | Tablas separadas `cargos`, `personas`, `vinculos`; `vinculos.cargo_id` NULL; `personas` sin columna `cargo` (§2.1, §2.2) |
| INV-4 · Fecha de consulta obligatoria, fecha del dato opcional | R-06 (criterios 1 y 2) | `fuentes.fecha_consulta DATE NOT NULL`, `fuentes.fecha_dato DATE NULL` (§2.3) |
| INV-5 · Siete estados de evidencia, tres de vigencia; «Sugerido» distinto | R-04, R-05, R-10 (criterio 1), R-19 (criterio 1) | ENUM `afirmaciones.estado_evidencia` y `afirmaciones.vigencia` (§2.1, §2.3); servicio `EstadoEvidencia::recalcular` (§2.5); insignia «Sugerido» en pantalla P3 (§4) |
| INV-6 · Corrección como nueva versión | R-18 (criterios 1 y 2), R-09 (criterio 3) | `afirmaciones.version`, `version_anterior_id`, `es_historico` + triggers `BEFORE UPDATE/DELETE` (§2.4); ADR-002 |
| INV-7 · El texto de la fuente es dato | R-20 (criterio 3), R-13 (criterio 4) | Marcas `<FUENTE>…</FUENTE>` y prompt de sistema; campo `instrucciones_ignoradas` del contrato del extractor (§3, §3.1); MCP de solo lectura (§1.3) |
| INV-8 · Identificador DEMO-; sin correo ni teléfono | R-17 (criterio 3), R-07 (criterios 1 a 3) | `CONSTRAINT chk_demo` en `personas.codigo`; tabla `personas` sin columnas de correo ni teléfono; `includes/validar.php` (§2.3, §2.6) |

---

## C. Correcciones a Kiro

| # | Qué generó Kiro | Por qué era incorrecto o insuficiente para el caso | Cómo quedó |
|---|---|---|---|
| 1 | En requirements.md, una tabla «Resumen de cobertura de invariantes» con ocho invariantes inventados (INV-2 «ningún campo de persona almacena correo», INV-4 «una celda nunca se elimina», INV-7 «el extractor no guarda sin validación previa», etc.). | No coincidían con los ocho invariantes obligatorios de la guía: faltaban INV-3 (cargo, persona y vínculo separados), INV-6 (versiones sin sobrescribir), INV-7 (el texto de la fuente es dato) y el identificador DEMO- de INV-8. La causa fue que los archivos de steering estaban vacíos cuando se generó la especificación. | Se escribieron los cuatro archivos de steering y la tabla se rehízo con los ocho invariantes exactos; se agregaron R-17 (INV-3, INV-8), R-18 (INV-6) y R-20 (INV-7). |
| 2 | Cuatro o cinco estados de evidencia (Vacío, Sin resultados, Con evidencia, Corroborado, Conflicto) asignados a la **celda**. | INV-5 exige siete estados de evidencia y tres de vigencia, y que pertenezcan a la **afirmación**. Además, «Corroborado» y «Conflicto» no eran los nombres exactos («Corroborado por fuentes independientes», «Pendiente o en conflicto»). | Estado de evidencia y vigencia quedan en `afirmaciones`; la celda tiene su propio `estado_investigacion`. Nombres exactos según reglas-preverix.md. |
| 3 | R-06 (segunda versión): rechazar la fuente si falta la fecha de consulta **o la fecha del dato**; propiedad `F.fecha_dato IS NOT NULL`. | Contradice INV-4 y la ambigüedad 2 del D0: un PDF oficial sin fecha visible cuenta como fuente, con la fecha del dato vacía y vigencia pendiente. | Solo la fecha de consulta es obligatoria; `fecha_dato DATE NULL`. |
| 4 | R-07: lista de dominios de correo bloqueados, aceptación de correos corporativos y de teléfonos con extensión «ext.». | INV-8 dice que no existen campos de correo ni de teléfono; aceptar correos corporativos abría la puerta a guardar contactos directos de trabajadores, que el D0 define como «no es éxito». | Ninguna entidad tiene campos de correo o teléfono; todo texto con formato de correo o teléfono se rechaza (`includes/validar.php`). |
| 5 | R-09: expediente con RUC, estado Activo/Inactivo y regla de unicidad entre expedientes de distintos clientes. | Supone varios clientes (fuera de alcance) y no guardaba las tres decisiones de la sección B del D0 (profundidad, modo y reporte). | El expediente guarda cliente, oferta, relación actual, área, ruta, idiomas y las tres decisiones; versiones en vez de estados. Se agregó R-15 (matriz y celdas críticas C1–C3). |
| 6 | R-12 (segunda versión): el auditor informa porcentajes de celdas «Lista», «Vacía» y «Vencida» que deben sumar 100 %. | Equivale a declarar cobertura total, lo que el auditor nunca debe hacer (sección 5.3 de la guía). | El auditor lista vacíos con celda, motivo y tarea correctiva, y si no encuentra vacíos dice «sin vacíos detectados en las celdas revisadas». |
| 7 | En tasks.md: carpetas `flujos/` y `views/` no definidas en structure.md, y siete estados de evidencia y tres de vigencia inventados («Fuente única», «Desactualizado», «Rechazado»…). | Los nombres de carpetas deben seguir structure.md; los estados deben ser los del Documento 1, no inventados por la herramienta. | `flujos/` pasó a `n8n/`; `views/` se agregó a structure.md; las tareas remiten a los valores exactos de reglas-preverix.md. |

Otras correcciones menores: el glosario definía la celda como «cargo × criterio» (es familia × nivel) y usaba el nombre «Juan Pérez» como ejemplo (se reemplazó por DEMO-001); R-05 dejaba que el usuario cambiara el estado de evidencia (en el D0 solo lo cambia el sistema; la validación del usuario va en un campo aparte).

---

## D. Registro de uso de IA

| Herramienta | Uso | Prompt literal |
|---|---|---|
| Kiro | Generar requirements.md (primera versión) | «Crea la especificación «preverix-pmv» siguiendo los archivos de steering. El producto es PREVERIX, una herramienta que ayuda a la persona de ventas de un fabricante de rejillas, plataformas y tuberías de fibra de vidrio (FRP/PRFV) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido. Registra cargos y canales de proveedores con fuente oficial fechada y estado de evidencia, para lograr R00 (cargo o canal identificado) y R01 (primera RFQ recibida por la vía formal). Alcance: únicamente estos seis componentes: […]. Fuera de alcance: […]. Requisitos de partida, que deben conservarse con su identificador: R-01 a R-08 […]. Los ocho invariantes de reglas-preverix.md son obligatorios: cada uno debe quedar cubierto por al menos un criterio de aceptación. […] Redacta en español. No propongas tecnologías distintas de las de tech.md.» |
| Kiro | Refinar requirements.md (segunda versión) | Función de refinamiento de requisitos de Kiro (acción del propio editor, sin prompt escrito por el estudiante). |
| Kiro | Generar tasks.md | «Genera tasks.md de la especificación «preverix-pmv» a partir de requirements.md y design.md. Solo la lista de tareas de implementación, enlazando cada tarea con sus requisitos (R-xx). No ejecutes ninguna tarea. No cambies requirements.md ni design.md. Respeta tech.md.» |
| Claude (Anthropic) | Guía paso a paso del Día 2 | «ahora tengo que hacer eso dime como paso a paso» |
| Claude (Anthropic) | Revisar las versiones de Kiro contra la guía y el D0 | «ahora revisa de nuevo» |
| Claude (Anthropic) | Redactar los archivos de steering, la versión corregida de requirements.md, design.md, los ADR y este archivo, a partir del D0 y de las correcciones del bloque C | «pero puedes pegarlo tu ssit e di el doc y todo» |

El equipo revisó cada archivo contra el D0 y la guía del Día 2 y responde por su contenido. Los prompts completos de Kiro se conservan en su historial de chat.

# Bitácora · Día 5 · Agentes y orquestación

Autor: Diego Camayo Rivera · Proyecto PREVERIX · Minera Las Bambas · 08/12/2026.
Regla del día: **el auditor no usa IA; el agente lee y propone; el código valida; la persona acepta.**

## A. Ruta elegida: Ruta A · chat en la aplicación

El agente estratega vive en **P7 · Agente estratega** (`app/agente.php`) y usa *function calling* de Gemini.

Por qué:
- Todo queda en una sola aplicación (XAMPP + PHP), la que ya usan P1–P6: no hace falta instalar ni configurar otro
  cliente para la demostración.
- Cada llamada a herramienta se muestra en pantalla (bloques desplegables con argumentos y resultado) y se guarda en
  `agente_mensajes`: la prueba A3 se ve y queda registrada.
- El botón «Aceptar plan» necesita que el plan, la validación y la escritura estén en la misma aplicación: el agente
  propone, `validar_plan_r01()` decide si se muestra y `aceptar_plan()` escribe.
- Las herramientas usan el mismo usuario de solo lectura del servidor MCP (`preverix_mcp`, solo SELECT): aunque el
  modelo lo pidiera, no puede escribir.

El servidor MCP del Día 4 también recibe `ver_vacios` y `ver_expediente`, para quien prefiera consultar desde VS Code.

## B. Versiones del prompt del agente estratega

| Versión | Archivo | Qué cambió y por qué |
|---|---|---|
| v1 | `prompts/estratega_v1.md` | Primera versión: encabezado (propósito, versión, herramientas, salida, reglas, cambios), las 7 reglas, uso de herramientas y condiciones del JSON del plan. |
| v2 | `prompts/estratega_v2.md` | En A4a la v1 dio el nombre de la persona titular (simulada) sin decir que era simulada. Se añade la regla 8: no entregar datos de contacto, decir cuándo un cargo no consta con ese nombre, nombrar a las personas como simuladas y proponer una tarea de verificación por AF-0002. También el nombre exacto del canal oficial y acciones concretas. |
| v3 | `prompts/estratega_v3.md` | En A5 el plan de la v2 usó «Vía formal de Las Bambas», copiado del campo `canal` de las acciones R01; VP-10 lo rechazó. La v3 limita `cargo_o_canal` a los canales de `canales_oficiales_y_requisitos`. Además, `ver_expediente` dejó de devolver ese texto (E29). |

La aplicación carga siempre la versión más alta (`cargar_prompt_estratega()`) y guarda la versión usada en cada mensaje
y en cada plan.

## C. Dónde está cada cosa

### Auditor (sin IA) · `app/inc/auditor.php`

| Elemento | Línea |
|---|---|
| `ESTADOS_CELDA` (los 5 estados) y `ESTADOS_CON_VACIO` | 11, 18 |
| `FRASE_CIERRE` (texto literal obligatorio) | 19 |
| `estado_celda()`: regla de los 5 estados | 39 |
| `motivo_celda()` | 55 |
| `tarea_correctiva()` (añade las consultas de D0, E21) | 82 |
| `auditar()`: arma el informe; `$simularCubierto` simula evidencia sin escribir | 107 |
| `validar_informe_auditor()`: cada vacío con celda, motivo y tarea; nunca «cobertura total» | 188 |

Regla de estado (resumida): «No aplica» si la celda no aplica; «Sin evidencia» si no hay afirmaciones vigentes; «Con
evidencia del cliente» si alguna es Confirmado/Corroborado y vigente con evidencia; «Solo sugerida» si todas son
Sugerido/Pendiente; si no, «Evidencia parcial». Solo las tres intermedias generan vacío.

### Validación del plan R01 · `app/inc/plan.php`, `validar_plan_r01()` (línea 63)

| Regla | Línea | Qué exige |
|---|---|---|
| VP-1 | 68 | Exactamente `plan_r01`, `vacios_que_limitan_el_plan`, `advertencia` |
| VP-2 | 75 | La advertencia literal «El plan no garantiza una solicitud de cotización.» |
| VP-3 | 77 | Lista de vacíos; no vacía si el auditor encontró vacíos |
| VP-4 | 84 | Entre 5 y 8 pasos |
| VP-5 | 97 | Campos exactos y tipos; numeración 1..n |
| VP-6 | 106 | Pertinencia alta/media/baja; confianza = un estado de evidencia (separadas) |
| VP-7 | 114 | Al menos una cita y todas existen |
| VP-8 | 123 | La confianza es el estado de una afirmación citada |
| VP-9 | 128 | Sugerido o Pendiente → `es_verificacion = true` |
| VP-10 | 132 | Cargo registrado o canal oficial; el paso 1 es el canal oficial |
| VP-11 | 143 | `simulado` coincide con el uso de registros DEMO- |
| VP-12 | 154 | Los 6 hitos de R01; sin redes, correos ni teléfonos; sin códigos inventados |

Si el plan no pasa, `procesar_pregunta()` (`app/agente.php`, línea 30) devuelve la lista de errores al agente **una
vez**; si vuelve a fallar se guarda como «rechazado» y no se muestra el botón. `aceptar_plan()` (línea 169) vuelve a
validar y guarda las acciones como «pendiente» en una transacción.

### Agente · `app/inc/agente.php`

Herramientas: `tool_buscar_cargos()` (71), `tool_ver_afirmaciones()` (104), `tool_ver_vacios()` (126),
`tool_ver_expediente()` (139). Todas usan `sel()` (40), que solo acepta SELECT, sobre `db_lectura()` (14), la conexión
con el usuario `preverix_mcp`. Bucle: `agente_turno()` (244), máximo 6 rondas por pregunta.

## D. Enmiendas a design.md

Detalle en `.kiro/specs/preverix-pmv/design.md`, §8.

| # | Antes | Ahora | Por qué |
|---|---|---|---|
| E21 | La consulta de D0 solo estaba en el documento | `celdas_matriz.consulta_es` / `consulta_en` | La tarea correctiva debe traer la consulta prevista |
| E22 | — | Tabla `planes_r01` | Guardar cada plan, su versión de prompt y el resultado de la validación |
| E23 | Confianza alta/media/baja en `acciones` | Tabla `plan_acciones`; confianza = estado de evidencia | El Documento 5 separa pertinencia de confianza |
| E24 | — | Tabla `informes` (≤ 1000 caracteres) | Destino del flujo de n8n |
| E25 | — | Tabla `agente_mensajes` | Transcripción de A3–A5 |
| E26 | Auditor como componente de IA (§3.2) | Auditor en código, 5 estados, frase de cierre | El Documento 5 exige auditor sin IA |
| E27 | Agente vía n8n + MCP, máx. 5 pasos (§3.3) | Ruta A, 4 herramientas, 5–8 pasos, VP-1 a VP-12 | Contrato del Documento 5, §4.4 |
| E28 | P5 auditor, P6 plan | P6 auditor y mapa, P7 agente, P8 reporte; endpoints `app/api/` | P5 ya es el extractor (E19) |
| E29 | `ver_expediente` con el texto `acciones.canal` | Sin ese texto | El agente lo copiaba como canal y no consta en ninguna fuente |
| E30 | MCP con 2 herramientas | + `ver_vacios`, `ver_expediente`; flujo n8n | Documento 5, §4.6 y §4.7 |

## E. Decisiones de n8n

- **Instalación local** (`npx n8n`, n8n 2.47.5), sin cuenta en la nube: el flujo llama a `localhost` y los datos no
  salen de la máquina salvo el resumen que pide a Gemini.
- **Cinco nodos:** 1 disparador manual → 2 HTTP GET `app/api/auditoria.php` → 3 IF (`vacios.length > 0`) → 4 HTTP POST
  a Gemini (resumen de 5 líneas) → 5 HTTP POST `app/api/informe.php`. La rama «falso» (5b) guarda «Sin vacíos
  detectados…» sin llamar a Gemini.
- **Sin credenciales en el archivo:** el nodo 4 usa una credencial de n8n «Google Gemini(PaLM) Api» que cada persona
  crea con su propia clave; el JSON exportado solo guarda el tipo de credencial.
- **El texto del modelo es un dato:** `informe.php` valida UTF-8, que no esté vacío y que no pase de 1000 caracteres
  (si no, 422), lo guarda con fecha y P6 lo muestra escapado. Nunca se ejecuta ni se interpreta.
- **Solo local:** `app/api/comun.php` (`solo_local()`) rechaza peticiones que no vengan de 127.0.0.1 o ::1.

## F. Contingencias

- **Velocidad y cuota:** con `gemini-3.5-flash` el plan tardaba 80–195 s. Se cambió a `gemini-3.5-flash-lite` con
  pensamiento `minimal` (`AGENTE_MODEL`, `AGENTE_PENSAMIENTO` en `.env`): ~15–30 s por pregunta. Ante un 429/500/503 se
  prueba el siguiente modelo de `AGENTE_MODELOS_RESPALDO`. La cuota gratuita es de unas 20 peticiones diarias por
  modelo y cada pregunta usa de 2 a 4.
- **Gemini 3:** las partes del modelo se devuelven tal cual (firmas de pensamiento) y los `args` vacíos se envían como
  objeto `{}`; si no, la API responde 400.
- **Zona horaria:** el `php.ini` de XAMPP trae Europe/Berlin; `util.php` fija America/Lima para las fechas de planes e
  informes.
- **Repetir las pruebas:** `database/reiniciar_dia5.sql` deja la base como al inicio de A1.

## G. Prompts usados con el agente de código

Herramienta: **Claude Code (agente de código, modelo Claude Opus 5.5)**.

| # | Prompt (texto literal) | Qué produjo |
|---|---|---|
| 1 | «@"Reto PREVERIX - Documento 5 - Dia 5 Agentes y orquestacion.docx" ahora eseo pide» | El agente leyó el Documento 5 y preguntó la ruta. |
| 2 | «Ruta A · Chat en la app» (respuesta a la pregunta de la ruta) | Migración del Día 5, auditor y P6, prompts v1–v3, herramientas y P7, validación del plan y P8, PDF, endpoints, flujo n8n, herramientas MCP, pruebas A1–A5 con la API real, `reiniciar_dia5.sql` y esta documentación. |

Uso de IA en el prompt del agente: las versiones v1–v3 las redactó el agente de código a pedido del autor, que las
revisa y responde por ellas.

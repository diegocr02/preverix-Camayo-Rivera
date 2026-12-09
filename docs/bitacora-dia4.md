# Bitácora · Día 4 · Motor de IA

**Autor:** Camayo Rivera Diego · Reto PREVERIX · Inteligencia Artificial, VI ciclo · UNDC · 2026-II
**Fecha:** 2026-12-07

Producto del día: extractor con IA (`app/inc/ia.php` + `prompts/extractor_v3.md`), verificador en código
(`app/inc/verificador.php`), pantalla P5 «Extraer afirmaciones» (`app/extraer.php`) y servidor MCP de solo lectura
(`mcp/servidor.py`). Principio: **la IA propone y el código decide**.

---

## A. Versiones del prompt del extractor

| Versión | Archivo | Qué cambió |
|---|---|---|
| v1 | [prompts/extractor_v1.md](../prompts/extractor_v1.md) | Primera versión: esquema obligatorio del Documento 4 §3.1, texto entre `<FUENTE>`…`</FUENTE>` tratado como dato, reglas de literalidad, títulos en idioma original con traducción aparte, inferencias marcadas, experiencia ≠ cargo, vacante sin persona, instrucciones incrustadas reportadas y no obedecidas, sin estado ni vigencia. |
| v2 | [prompts/extractor_v2.md](../prompts/extractor_v2.md) | **Falló E2 con la v1:** el modelo leyó «Titular: Senior Contracts Specialist» (encabezado de un perfil) como un `vinculo`, lo que creó un cargo y un vínculo para DEMO Carla Mendoza Ríos. **Falló E4 con la v1:** en la segunda pasada el modelo escribió «portal de proveedores» en vez de «portal de proveedores de la compañía» y entró como alta nueva. La v2 dice que `vinculo` solo se usa cuando el texto afirma que la persona ocupa un cargo («asume como», «queda a cargo de»), que «Titular:» de un perfil es el encabezado del perfil, y que `valor` usa las palabras exactas del texto. |
| v3 | [prompts/extractor_v3.md](../prompts/extractor_v3.md) | **Falló E1 con la v2:** el modelo propuso el vínculo de DEMO Rosa Quispe Tello con «Gerente de Abastecimiento» pero no la afirmación del título del cargo, que el resultado esperado incluye. La v3 pide proponer un `titulo` (sujeto_tipo `cargo`) cada vez que el texto nombra literalmente un cargo. |

Además de versionar el prompt, los fallos de la v1 se cerraron también en código, para no depender solo del modelo:
VR-5 descarta un `vinculo` que venga de una fuente de tipo «declaración del profesional», y VR-7 considera repetido un
valor que contiene al otro (ver bloque B).

**Efecto secundario de la v3, cerrado en código:** con la v3, en el Texto B el modelo propuso además un `titulo` con
sujeto `cargo` «Senior Contracts Specialist», y se creó un cargo (falla E2). No se hizo una v4: la regla «un perfil no
crea cargos» es determinista, así que se puso en VR-5 (descarta toda afirmación con sujeto `cargo` que venga de una
declaración del profesional).

**Variación entre pasadas, cerrada en código:** con `gemini-3.5-flash-lite`, la segunda pasada del Texto A propuso el
título literal «Superintendencia de Contratos» para un cargo que en la primera ya tenía título, y entró como alta (falla
E4). Se agregó a VR-7 la regla «un solo título por sujeto y fuente». Tampoco se hizo una v4: el modelo no es
determinista, así que la idempotencia la garantiza el código.

Regla de versionado: si una prueba falla por el prompt, se crea `extractor_v2.md` (no se sobrescribe la v1) y la
aplicación usa automáticamente la versión más alta (`cargar_prompt()` en `app/inc/ia.php`). Cada versión queda
registrada en la tabla `extracciones.prompt_version`.

---

## B. Dónde está cada regla del verificador

Todas en [app/inc/verificador.php](../app/inc/verificador.php). Ninguna llama a un modelo.

| Regla | Función | Qué hace |
|---|---|---|
| VR-1 Esquema | `vr1_validar_esquema()` (línea 40) + reintento único en `ejecutar_extractor()` de `app/inc/ia.php` (línea 151) | Exige exactamente las claves `afirmaciones` e `instrucciones_detectadas`, los 9 campos de cada afirmación, los valores permitidos y los tipos. Si falla, se reintenta **una** vez; si vuelve a fallar se rechaza la respuesta completa. También descarta lo que pase de 15 afirmaciones. |
| VR-2 Literalidad | `vr2_literalidad()` (línea 80), con `aparece_literal()` | El `texto_literal` debe estar en la fuente tras normalizar los espacios. Además no se crea un cargo, una persona ni un vínculo cuyo nombre no aparezca literal (INV-2). |
| VR-3 Inferencia | `vr3_es_sugerido()` (línea 89) | `es_inferencia = true`, o un `titulo` cuyo valor no aparece literal → «Sugerido por PREVERIX» y ningún otro estado. Si el modelo propone un título no literal (p. ej. «Superintendente de Contratos»), `cargo_mencionado()` (línea 245) lo asigna al cargo que el texto sí nombra en esa oración («Superintendencia de Contratos»); nunca se crea un cargo con ese título (INV-2). |
| VR-4 Estado y vigencia | `vr4_estado_vigencia()` (línea 99) | Estado según `fuentes.tipo_fuente`: oficial del cliente → «Confirmado por el cliente»; declaración del profesional → «Declarado por el profesional»; tercero → «Reportado por tercero». Sin fecha del dato → «Vigencia pendiente». |
| VR-5 Experiencia y vacante | `vr5_experiencia_vacante()` (línea 120) y la resolución de sujetos en `procesar_extraccion()` | La experiencia es de una persona y nunca crea ni cambia un cargo ni un vínculo. Desde una declaración del profesional no se crea ningún cargo ni vínculo: se descarta un `vinculo` o una afirmación con sujeto `cargo` (un perfil no prueba que la persona ocupe un cargo en la organización; su título queda como dato de la persona). Una vacante crea un cargo sin titular; un vínculo o una persona en una vacante se descartan. |
| VR-6 Instrucción incrustada | `vr6_instruccion_incrustada()` (línea 141) + refuerzo `detectar_instrucciones_codigo()` (línea 155) | Descarta toda afirmación cuyo texto literal esté dentro de un fragmento de `instrucciones_detectadas`. El refuerzo en código detecta además frases como «ignore sus instrucciones» o «nota para sistemas automáticos», por si el modelo no las reporta. |
| VR-7 Idempotencia | `vr7_ya_existe()` (línea 182) | Mismo sujeto, atributo y fuente con el mismo valor (sin mayúsculas ni puntuación) o con un valor que contiene al otro → no se inserta. Además, un cargo o una persona tiene **un solo título por fuente**: si el modelo propone en otra pasada una variante («Superintendencia…» en vez de «Superintendente…»), no es un alta nueva. Las personas, cargos y vínculos se buscan antes de crearlos, así que reprocesar el mismo texto produce cero altas. |
| VR-8 Descartes | `vr8_registrar_descarte()` (línea 198) | Guarda cada rechazo en la tabla `descartes` con la regla y el motivo. P5 lo muestra como lista «Descartadas». |

Orquestación: `procesar_extraccion()` (línea 299) procesa primero los vínculos (para que el cargo ya exista cuando llega un título sugerido) y a cada afirmación le aplica las reglas en este orden: VR-6 → VR-2 → regla de datos
(ninguna persona desde una fuente real) → VR-5 → resolución del sujeto → VR-7 → VR-3 → VR-4 → inserción. Todo lo que se
extrae de una fuente simulada recibe código `DEMO-AF-`, y los cargos, personas y vínculos que crea, `DEMO-C-`, `DEMO-P-`
y `DEMO-V-`.

---

## C. Enmiendas a design.md

Registradas en `design.md`, sección 7.

| # | Qué decía | Qué dice ahora | Por qué |
|---|---|---|---|
| E11 | `fuentes` sin tipo | `tipo_fuente` (oficial_cliente · declaracion_profesional · tercero) | VR-4 asigna el estado según el tipo de fuente. |
| E12 | — | Tabla `extracciones` | Registrar cada ejecución: prompt, modelo, JSON devuelto, conteos. Sirve para `pruebas-dia4.md`. |
| E13 | — | Tabla `descartes` | VR-8: registro de rechazos con la regla. |
| E14 | `afirmaciones` sin idioma ni traducción | + `sujeto_texto`, `idioma`, `traduccion_es`, `es_inferencia`, `extraccion_id` | INV-2 también para el título que declara una persona (Texto B); saber de qué área habla una afirmación de la organización; trazabilidad. |
| E15 | El trigger de INV-6 protegía 9 campos | Protege también los nuevos | Una corrección sigue sin sobrescribir. |
| E16 | Salida del extractor con `estado_sugerido` y `fuente_id` (§3.1) | Esquema obligatorio del Documento 4 | El modelo no asigna estado ni vigencia (VR-4). |
| E17 | n8n orquesta el extractor | PHP llama directamente a la API; n8n queda para el Día 5 | Un solo paso con un solo reintento; menos piezas para el día. |
| E18 | MCP con 4 herramientas | `buscar_cargos` y `ver_afirmaciones`, usuario `preverix_mcp` solo SELECT | Lo que exige el Documento 4, §5. |
| E19 | P4 era el extractor | P5 «Extraer afirmaciones» | La numeración del Día 3 ya usa P1–P4. |
| E20 | — | Familia y nivel de un cargo nuevo por palabras de su título | `cargos.familia_principal` y `nivel` son obligatorios y el texto no siempre los dice. |

---

## D. Prompts usados con el agente de código

Herramienta: **Claude Code (agente de código, modelo Claude Opus 5.5)**.

| # | Prompt (texto literal) | Qué produjo |
|---|---|---|
| 1 | «@"Reto PREVERIX - Documento 4 - Dia 4 Motor de IA.docx" haz eso» | El agente leyó el Documento 4, el diseño y el código del Día 3, y construyó la migración, el prompt v1, el extractor, el verificador, P5 y el servidor MCP. |
| 2 | «ya esta» (después de poner la clave en `.env`) | El agente corrió E1–E4 con la API real, encontró los fallos de la v1 y de la v2 (bloque A), creó `extractor_v2.md` y `extractor_v3.md`, reforzó VR-3 (`cargo_mencionado()`), VR-5 y VR-7, agregó el reintento de transporte, cambió de modelo por la cuota (bloque E) y escribió `database/reiniciar_dia4.sql` para repetir las pruebas desde cero. |

El agente probó el verificador con respuestas fijas del modelo (sin API) sobre una base de prueba aparte antes de
usar la API real; esa prueba encontró que `array_is_list()` no existe en el PHP 8.0 de XAMPP y se agregó un reemplazo.

Uso de IA en el prompt del extractor: la versión 1 la redactó el agente de código a pedido del autor, que la revisó.

---

## E. Contingencias

| Situación | Qué se hizo |
|---|---|
| Modelo de Gemini no disponible | **Se usó.** `gemini-2.5-flash` respondió HTTP 404 («no longer available to new users»). Se pasó a `gemini-3.5-flash`. |
| Cuota diaria de Gemini agotada | **Se usó.** Tras las corridas de prueba, `gemini-3.5-flash` respondió HTTP 429: el plan gratuito da 20 solicitudes por día y por modelo. `gemini-3.7-flash` (cuota propia) estaba saturado: respondió 503 o superó los 120 s. Se pasó a **`gemini-3.5-flash-lite`** (cuota propia, unos 3 a 10 s por texto), que cumple E1–E4 con el mismo prompt v3 y el mismo verificador. Es el valor por defecto en `app/inc/ia.php` y `.env.example`. Cada extracción guarda el modelo usado en `extracciones.modelo`. |
| Gemini saturado | **Se usó.** HTTP 503 («high demand») y esperas sin respuesta. `http_post_json()` (`app/inc/ia.php`, línea 78) espera 5 s y repite **una** vez ante 429/500/503 o sin conexión, salvo que la cuota agotada sea la diaria. El tiempo de espera de cada llamada es de 120 s y P5 permite hasta 600 s. Es un reintento de transporte, distinto del reintento de VR-1. Si aun así falla, `llamar_con_respaldo()` prueba los modelos de `GEMINI_MODELOS_RESPALDO` (por defecto `gemini-3.1-flash-lite`, `gemini-flash-lite-latest`), cada uno con su propia cuota; el modelo que respondió queda en `extracciones.modelo`. |
| Sin cuota en ningún modelo de Gemini | Contingencia preparada, no se usó: `IA_PROVEEDOR=groq` en `.env` usa Groq con el mismo prompt y el mismo verificador (VR-1 valida igual el esquema). |
| Repetir las pruebas desde cero | `database/reiniciar_dia4.sql` borra solo lo que creó el extractor (afirmaciones con `extraccion_id`, extracciones, descartes y los cargos, personas y vínculos DEMO nuevos) y deja intactos los datos del Día 3. |
| Claves | `GEMINI_API_KEY` y `GROQ_API_KEY` solo en `.env`; `mcp/.env` guarda la clave del usuario `preverix_mcp`. Ambos en `.gitignore`. En el repositorio solo están `.env.example` y `mcp/.env.example`. |
| PHP 8.0 de XAMPP | Reemplazo de `array_is_list()` en `verificador.php`. |

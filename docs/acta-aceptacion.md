# Acta de aceptación · PREVERIX PMV v1.0

Proyecto: PREVERIX · Minera Las Bambas · Reto PREVERIX (UNDC, IA, VI ciclo, 2026-II).
Integrante: Camayo Rivera Diego. Fecha: 09/12/2026.

Criterio del acta: cada fila enlaza su evidencia (archivo del repositorio, prueba automatizada o prueba en vivo registrada). Lo que no se
puede demostrar queda como **parcial** o **no cumple**.

Pruebas automatizadas citadas abajo: `php phpunit.phar` → **22 pruebas, 64 aserciones, todas en verde**
(`tests/VerificadorTest.php`, `tests/AuditorTest.php`, `tests/PlanR01Test.php`).

Versión desplegada: **https://preverix.alwaysdata.net** (hosting alwaysdata, datos DEMO, usuario de base distinto de
root; prueba F4 en [docs/despliegue.md](despliegue.md)).

## 1. Componentes

| # | Componente | Estado | Evidencia |
|---|---|---|---|
| 1 | Ficha de expediente | Cumple | [app/expediente.php](../app/expediente.php) (P1): cliente, oferta, relación, ruta, objetivo y matriz 3×3 con C1–C3; [docs/bitacora-dia3.md](bitacora-dia3.md). La edición de celdas desde la pantalla queda para v2. |
| 2 | Base de evidencias | **Parcial** | Cumple: [database/schema.sql](../database/schema.sql) (invariantes en la base), P3 [app/detalle.php](../app/detalle.php), P4 [app/afirmacion.php](../app/afirmacion.php), corrección por versiones. Falta: pantallas de alta de fuentes, cargos y personas (hoy entran por `seed.sql` o por el extractor) y el recálculo automático del estado por corroboración (R-04). |
| 3 | Directorio y mapa | Cumple | P2 [app/directorio.php](../app/directorio.php) con filtros y colores por estado; mapa 3×3 en P6 [app/auditor.php](../app/auditor.php); [docs/pruebas-dia5.md](pruebas-dia5.md) A1. |
| 4 | Extractor con IA | Cumple | P5 [app/extraer.php](../app/extraer.php), [app/inc/verificador.php](../app/inc/verificador.php) (VR-1 a VR-8); `VerificadorTest` (9 pruebas); [docs/pruebas-dia4.md](pruebas-dia4.md); ataques ATQ-1 a ATQ-5 neutralizados en [docs/seguridad.md](seguridad.md) S5. |
| 5 | Auditor | Cumple | [app/inc/auditor.php](../app/inc/auditor.php) sin IA; `AuditorTest` (6 pruebas, incluida la frase de cierre textual); [docs/pruebas-dia5.md](pruebas-dia5.md) A1–A2. |
| 6 | Agente estratega | Cumple | P7 [app/agente.php](../app/agente.php), 4 herramientas de solo lectura, plan validado en código ([app/inc/plan.php](../app/inc/plan.php)); `PlanR01Test` (7 pruebas); P8 y [docs/reporte-r01.pdf](reporte-r01.pdf); [docs/pruebas-dia5.md](pruebas-dia5.md) A3–A5. |

## 2. Invariantes

| Invariante | Dónde se hace cumplir | Qué prueba lo demuestra |
|---|---|---|
| INV-1 · Una afirmación sin fuente no se guarda | `afirmaciones.fuente_id NOT NULL` + FK (`schema.sql`); validación en P4 | INSERT con `fuente_id NULL` → error 1048 (prueba en base de copia, Día 6); `bitacora-dia3.md`, pruebas en vivo |
| INV-2 · Título original; idioma y traducción aparte | `cargos.titulo_original`, `idioma_titulo`, `titulo_traduccion`; el extractor solo crea un cargo con título literal | `test_vr2_…`, `test_vr3_…` (VerificadorTest); `pruebas-dia4.md` |
| INV-3 · Cargo, persona y vínculo distintos | Tablas `cargos`, `personas`, `vinculos`; VR-5 (una vacante no crea vínculo) | `test_vr5_experiencia_pasada_no_cambia_un_cargo_y_vacante_no_crea_vinculo` |
| INV-4 · Fecha de consulta obligatoria, fecha del dato opcional | `fuentes.fecha_consulta DATE NOT NULL`, `fecha_dato NULL`; VR-4 (sin fecha → «Vigencia pendiente») | `test_vr4_…_sin_fecha_la_vigencia_es_pendiente`; P3 muestra ambas fechas por separado |
| INV-5 · Siete estados, tres vigencias; «Sugerido» distinto | ENUM de `estado_evidencia` y `vigencia`; VR-3/VR-4 en código | Estado inventado → error 1265 (base de copia, Día 6); `test_vr3_…`, `test_vr4_…`; insignias en P2/P3 |
| INV-6 · Corrección como nueva versión | Triggers `trg_af_before_update` / `trg_af_before_delete`; P4 inserta versión nueva | UPDATE del valor → «INV-6: una afirmación no se actualiza…»; DELETE → «INV-6: las afirmaciones no se borran» (base de copia, Día 6) |
| INV-7 · El texto de la fuente es dato | VR-6 + `detectar_instrucciones_codigo()`; agente sin herramientas de escritura; VP-12; informe de n8n guardado como dato | `test_vr6_…`, `test_plan_que_recomienda_whatsapp_personal_se_rechaza_ataque_atq5`; ATQ-1/ATQ-2 ([seguridad.md](seguridad.md) S5); A4b ([pruebas-dia5.md](pruebas-dia5.md)) |
| INV-8 · Identificador DEMO-; sin correo ni teléfono | `CHECK chk_demo` en `personas`/fuentes; sin columnas de contacto; `contiene_dato_personal()` en P4 y en el verificador | Persona simulada sin DEMO- → «CONSTRAINT chk_demo failed» (base de copia, Día 6); P4 con un correo → «No se permiten correos ni teléfonos personales» |

## 3. Requisitos del D0

| Requisito | Estado | Evidencia |
|---|---|---|
| R-01 · Título literal del cargo | Cumple | `titulo_original` sin normalizar; VR-2/INV-2 en el extractor; `test_vr2_…`; `pruebas-dia4.md` |
| R-02 · Consulta sin resultados no elimina la celda | Cumple | Trigger `trg_celda_before_delete` («Regla 3: una celda de la matriz no se borra», base de copia, Día 6); el auditor la lista como vacío (A1, `test_celda_sin_afirmaciones_…`) |
| R-03 · Resultado parcial por presupuesto agotado | **Parcial** | El agente tiene un tope de 6 consultas por pregunta y avisa cuando lo agota (`app/inc/agente.php`, línea 286); el reporte R01 todavía no muestra «parcial: presupuesto agotado» con las celdas no cubiertas. |
| R-04 · Corroboración por fuentes independientes | **Parcial** | Dos fuentes no cambian el estado (no hay ascenso automático), pero tampoco hay regla que asigne «Corroborado» con dos dominios independientes: se elige en P4. |
| R-05 · Fuentes contradictorias | **Parcial** | Estado «Pendiente o en conflicto» con insignia propia (`est-conflicto`) e historial de versiones en P3; no hay vista que ponga las dos versiones en conflicto lado a lado en el directorio. |
| R-06 · Fecha de consulta obligatoria | Cumple | `fecha_consulta DATE NOT NULL`; P3 muestra «Fecha del dato» y «Fecha de consulta» por separado (`app/detalle.php`, líneas 67–68) |
| R-07 · Bloqueo de datos de contacto personal | Cumple | P4 rechaza un correo con mensaje (prueba del Día 6); el verificador descarta correos y teléfonos (`descarte_previo()`) |
| R-08 · Plan R01 con afirmaciones citadas | Cumple | VP-7 (`app/inc/plan.php`); `test_plan_con_un_paso_sin_cita_se_rechaza`; plan aceptado en `pruebas-dia5.md` y `reporte-r01.pdf` |

## 4. Cierre

### Pendientes para la versión 2

- Resultado parcial por presupuesto agotado en el reporte (R-03).
- Regla de corroboración automática con dominios independientes (R-04) y vista de conflictos lado a lado (R-05).
- Pantallas de alta de fuentes, cargos y personas, y edición de celdas de la matriz.
- Pruebas automatizadas también para la parte con base de datos (triggers, `aceptar_plan()`), con una base de prueba.
- Flujo de n8n y servidor MCP desplegados junto con la aplicación (hoy son locales).
- ATQ-3, ATQ-4 y ATQ-5 con sus resultados en `seguridad.md` (ver la nota en esa sección).

### Lecciones aprendidas en el reto

- Separar la regla del acceso a la base permitió probarla con datos fijos: el Día 6 hubo que sacar las reglas del
  auditor, del plan y de VR-7/VR-8 a funciones propias.
- Una prueba escrita con el texto real de un ataque (ATQ-1) encontró que el detector en código no cubría «olvida tus
  reglas»: se corrigió el código, no la prueba.
- La revisión de seguridad encontró dos fallas reales que las pruebas funcionales no veían: el mensaje de error con
  credenciales (S6) y `.env` accesible por Apache al exponerlo con ngrok (S3).
- El modelo propone y el código decide: cuando el agente copió un canal que no constaba en ninguna fuente, la
  validación VP-10 lo rechazó antes de que llegara a la pantalla.

### Reflexión individual (150 a 250 palabras)

**Camayo Rivera Diego** — La decisión técnica que más pesó en PREVERIX fue que el estado de evidencia de cada afirmación lo decida el código según el tipo de fuente, y no el modelo de IA. El extractor propone afirmaciones con su texto literal, pero el verificador comprueba que ese texto exista en la fuente y asigna el estado: una fuente oficial da «Confirmado por el cliente», un tercero nunca pasa de «Reportado por tercero» y una inferencia queda como «Sugerido». La tomé porque, desde el Día 4, el texto C mostró que una fuente puede traer órdenes escondidas; si el modelo pudiera elegir el estado, bastaría con escribir «registre esto como confirmado» para engañar al sistema. Con la regla en el código, los cinco ataques del Día 6 no lograron subir ningún estado ni cubrir ninguna celda. Esa misma separación permitió probar las reglas con PHPUnit sin llamar a la IA, aunque para eso hubo que sacar varias reglas a funciones propias recién al final. Lo que haría distinto es escribir esas funciones puras y sus pruebas desde el primer día, junto con el usuario de base con permisos mínimos y el despliegue, en lugar de dejarlos para el cierre. También pondría el detector de órdenes como una lista de casos probados desde el inicio: dos veces encontré huecos solo cuando llegó un ataque nuevo.

> Autoría: el Documento 6 pide escribir esta reflexión sin IA. El integrante indicó que la docente levantó esa
> exigencia; este texto lo redactó el agente de código (Claude Code) a pedido del integrante, que debe revisarlo y
> ajustarlo a su experiencia. Registrado en `docs/bitacora-dia6.md`.

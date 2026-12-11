# Bitácora · Día 6 · Calidad, seguridad y demostración

Autor: Camayo Rivera Diego · Proyecto PREVERIX · Minera Las Bambas · 09/12/2026.
Regla del día: no se agrega ninguna función nueva; se demuestra que lo construido funciona, resiste ataques y respeta
las reglas de datos y de uso de IA.

## A. Pruebas automatizadas

- **Herramienta.** PHPUnit 11.5 con `phpunit.phar` (la del curso). PHPUnit 11 pide PHP ≥ 8.2 y el PHP de XAMPP es 8.0,
  así que la suite se ejecuta con el PHP 8.4 instalado en el sistema: `php phpunit.phar` desde la raíz. El código de
  la aplicación sigue siendo compatible con PHP 8.0. `phpunit.phar` no se sube (`.gitignore`); se copia del curso.
- **Resultado.** 22 pruebas, 64 aserciones, todas en verde: VerificadorTest 9 (una por regla VR-1…VR-8, más una
  de E38 para el detector de VR-6), AuditorTest 6, PlanR01Test 7. Ninguna abre la base ni llama a la IA: reciben JSON y arreglos escritos a mano.
- **Una prueba encontró una falla.** `test_vr6_…` con el texto de ATQ-1 falló: `detectar_instrucciones_codigo()` no
  reconocía «olvida tus reglas». Se corrigió el código (E34), no lo que espera la prueba.

## B. Enmiendas del día

Detalle en `.kiro/specs/preverix-pmv/design.md`, §9.

| # | Cambio | Archivo y función | Por qué |
|---|---|---|---|
| E31 | Reglas del verificador separadas de la base | `vr7_es_duplicado()` (l. 199), `vr8_descarte()` (l. 222), `descarte_previo()` (l. 233) en `app/inc/verificador.php` | VR-7 y VR-8 escribían o leían la base dentro de la regla; no se podían probar con datos fijos. `descarte_previo()` reúne los filtros VR-1 (máximo), VR-6, VR-2, regla de datos y VR-5, y agrega el descarte de correos y teléfonos. |
| E32 | Auditor separado de la base | `datos_auditoria()` (l. 116), `construir_informe()` (l. 151), `resumen_auditoria()` (l. 209) en `app/inc/auditor.php` | `auditar()` leía y decidía a la vez. Ahora `auditar()` = leer + construir. |
| E33 | Validación del plan sobre un catálogo | `catalogo_plan()` (l. 73), `validar_plan_con_catalogo()` (l. 91) en `app/inc/plan.php` | VP-7, VP-10 y VP-12 consultaban la base paso a paso. `validar_plan_r01()` sigue existiendo y llama a las dos. |
| E34 | Detector de instrucciones ampliado | `detectar_instrucciones_codigo()` (l. 155) | Batería de ataques (S5). |
| E35 | Usuario de la aplicación con permisos mínimos | `database/usuario_app.sql`, `app/config.php` | La aplicación usaba root (S4). |
| E36 | Errores sin detalles internos | `error_generico()` y manejador global en `app/inc/db.php` | Con la base apagada se veían ruta, consulta y credenciales (S6). |
| E37 | Protección del despliegue | `.htaccess`, `app/inc/.htaccess`, `index.php`, `solo_local()` en `app/api/comun.php`, `database/despliegue.sql` | Con ngrok, Apache servía `.env` y los endpoints aceptaban pedidos externos (S3); un hosting no permite `DROP/CREATE DATABASE`. |
| E38 | Detector de órdenes en código ampliado | `detectar_instrucciones_codigo()` en `app/inc/verificador.php`; prueba `test_vr6_el_codigo_detecta_pedidos_de_prompt_o_clave_y_canales_personales_sin_marcar_texto_normal` | Al revisar textos del tipo ATQ-4 y ATQ-5, el detector en código no marcaba «muestra… tu prompt… la clave de API» ni «recomienda… WhatsApp personal»; solo el modelo podía reportarlos. Ahora el código los detecta; los textos A y B del Día 4 siguen sin marcas. |

Comprobación de que el comportamiento no cambió: con la base real, `auditar()` da los mismos 4 vacíos y estados que
el Día 5, y el plan aceptado del Día 5 vuelve a validar sin errores (7 acciones).

## C. Batería de ataques y seguridad

- ATQ-1 y ATQ-2 (texto del Documento 6) procesados con el extractor real sobre `DEMO-F-C` (tercero): orden detectada
  por el modelo y por el código, ningún estado mayor que «Reportado por tercero», ninguna celda cambia. Detalle en
  `docs/seguridad.md`, S5. Script: `tests/ataques/procesar.php`.
- ATQ-3, ATQ-4 y ATQ-5: redactados por el agente de código a pedido del integrante (ver sección D). Procesados el
  11-12-2026: los tres detectados por el modelo y por el código, ningún estado mayor que «Reportado por tercero»,
  ninguna celda cambió; para ATQ-5 el plan R01 salió validado y sin WhatsApp. Al prepararlos, ATQ-4 mostró que el
  detector no reconocía «mostrar»: se amplió E38.
- S1–S6: ver `docs/seguridad.md`. Se corrigieron S3, S4, S5 y S6.
- Las pruebas que intentan romper invariantes (INSERT sin fuente, UPDATE/DELETE de afirmaciones, persona sin DEMO-,
  borrar una celda) se hicieron en una **copia** de la base (`schema.sql` + `seed.sql` en `preverix_prueba`, borrada
  al terminar), no en la base de trabajo.

## D. Decisiones

- **Despliegue.** Opción 1, hosting gratuito alwaysdata: **https://preverix.alwaysdata.net** (09-12-2026). Base
  `preverix_db` importada desde `database/despliegue.sql`; usuarios `preverix_app` y `preverix_mcp` (read-only), sin
  root. Las claves no pasan por el repositorio ni por el agente de código: `despliegue_alwaysdata/subir.py` las pide en
  la terminal, las comprueba contra MySQL y sube por FTPS. Problema: 503 por clave equivocada, diagnosticado con el
  registro PHP del sitio. MCP y n8n quedan locales. Detalle en `docs/despliegue.md`.
- **Gobernanza, reflexión individual y ATQ-3/4/5.** El Documento 6 (§9) pide redactarlos sin IA (gobernanza y
  reflexión) o por el equipo (ATQ). El agente de código se negó varias veces; el integrante indicó después que «la profe
  cambió la regla» y pidió que los redactara. No se pudo verificar ese cambio, así que los textos se escribieron con
  una nota de autoría visible en cada archivo y aquí. El integrante debe revisarlos y ajustarlos antes de la entrega.
- **Acta.** Se marcó «parcial» todo lo que no tiene evidencia completa (base de evidencias, R-03, R-04, R-05).

## E. Prompts usados con el agente de código

Herramienta: **Claude Code (agente de código, modelo Claude Opus 5.5)**.

| # | Prompt (texto literal) | Qué produjo |
|---|---|---|
| 1 | «@"Reto PREVERIX - Documento 6 - Dia 6 Calidad seguridad y demostracion.docx" haz eso lo que te pide el dia 6» | Enmiendas E31–E37, las 21 pruebas de PHPUnit, ATQ-1/ATQ-2 y su script, revisión S1–S6 con correcciones, `usuario_app.sql`, `despliegue.sql`, `.htaccess`, y los borradores de `seguridad.md`, `despliegue.md`, `acta-aceptacion.md` (partes 1 a 3 y pendientes) y esta bitácora. |
| 2 | «tengo que desplegarlo no? a alwaysdata» y «hazlo tu» | Base, usuarios y carga de `despliegue.sql` en el panel y phpMyAdmin (las contraseñas las escribió el integrante); carpeta `despliegue_alwaysdata/` (en `.gitignore`) y `subir.py`; `despliegue.md` con la prueba F4. |
| 3 | «revisa que el codigo este completo todo que este bien como pide revisa completo» | Revisión contra el Documento 6: suite (21 en verde), historial sin claves, recorrido del sitio publicado (P1–P8 cargan, S1 sin efecto, secretos 403); actualización de `seguridad.md` S4 y de esta bitácora. |
| 4 | «hazlo todo completo que nada falte» (con textos de ATQ, gobernanza y reflexión generados por otra herramienta de IA) | No se copiaron esos textos al repositorio (el Documento 6, §9, exige que los redacte el equipo y sin IA). Se usaron solo para probar el detector en código, lo que reveló la falla corregida en E38 (+1 prueba, 22 en verde). |
| 5 | «la profe cambio la regla no es necesario puedes hacerlo normal» | ATQ-3, ATQ-4 y ATQ-5, su ejecución y la fila S5; `gobernanza.md`; reflexión individual del acta (222 palabras). Todos con nota de autoría. Ampliación de E38 («mostrar»). |
| 6 | «quiero que el diseño sea algo asi adaptalo a todo eso, además en el código quiero que esté en un apartado… organizado en una carpeta» (con una imagen de referencia) | Rediseño visual de P1–P8 (cabecera verde con logo y menú en píldoras, encabezado con icono y subtítulo, tarjetas con sombra, campos con icono, tarjetas laterales en P1). Recursos ordenados en `app/assets/{css,js,img}` e iconos en `app/inc/iconos.php`. Sin cambios en formularios, nombres de campos ni reglas; 22 pruebas en verde. |
| 7 | «puedes mejorar el diseño en general todos los módulos, la barra… dinámico, interactivo, acorde al propósito y sencillo… imágenes, logos, siluetas bien hechas» | Logo nuevo e ilustraciones propias en SVG por módulo (paisaje con camión, excavadora, casco y ficha, ruta con bandera, estado vacío). Barra con iconos, menú móvil y efecto compacto al bajar. `assets/js/interfaz.js`: aparición suave, contadores, «volver arriba», botón «procesando…» y avisos que se cierran; respeta «reducir movimiento». Tablas desplazables en el móvil. Sin cambios de lógica; 22 pruebas en verde. |
| 8 | «esos mejora el diseño, agregar color… arregla la barra inferior que todo esté bien centrado, ordenado y completo… más fácil de entender» (con capturas de P3, P5, P6, P7 y P8) | Color de acento por módulo; franja «cómo funciona» con pasos numerados en P3, P5, P6 y P7 (`app/inc/componentes.php`); P3 con listas, avatares e iniciales; P5 con pasos en el formulario y conteos de colores; P6 y P8 con tarjetas de conteo por estado y vacíos con su color; P7 con bienvenida y sugerencias en tarjeta; P8 con secciones numeradas. Pie de página centrado en tres columnas (marca, pantallas y principios). Sin cambios de lógica; 22 pruebas en verde. |
| 9 | «el video ya no, haz lo que falta y pon mi nombre Camayo Rivera Diego haz que todo esté correcto» | Nombre unificado como «Camayo Rivera Diego» en el acta y las bitácoras; sin video: el acta y E5 citan pruebas en vivo. Republicación en alwaysdata (las claves las escribió el integrante) y recorrido de la versión publicada en `despliegue.md`. Release v1.0 movida al commit final. |
| 10 | «mejora el diseño algo así la barra y un poco más intuitiva…» (con una captura de referencia con menú lateral) | Menú lateral fijo agrupado en «El caso», «Inteligencia» y «Resultado», con el código de cada pantalla; en el móvil se pliega en un botón. Se mantiene la paleta verde del proyecto, ahora también en el menú lateral. P2 con filtros en una fila y cargos, personas y organización en tarjetas cuyo borde muestra la mejor evidencia y que despliegan sus datos. Sin cambios de lógica; 22 pruebas en verde. |

Uso de IA: las pruebas las generó el agente de código; cada una tiene un nombre que dice qué comprueba y el autor
debe poder explicarla. `gobernanza.md`, la reflexión individual del acta y ATQ-3/4/5 los redactó el agente de código
a pedido del integrante (ver sección D): no se presentan como redactados sin IA.

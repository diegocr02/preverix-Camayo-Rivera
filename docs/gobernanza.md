# Gobernanza y datos · PREVERIX PMV v1.0

> **Autoría.** El Documento 6 (§6 y §9) pide redactar esta ficha sin IA. El integrante indicó que la docente levantó
> esa exigencia; esta versión la redactó el agente de código (Claude Code) a pedido del integrante, a partir del
> código y de los documentos del repositorio. Queda registrado en `docs/bitacora-dia6.md`.

## A. Finalidad y usuarios

PREVERIX ayuda a un **vendedor de FRP/PRFV** (rejillas, plataformas y tuberías) que nunca le ha vendido a **Minera Las
Bambas** a entender cómo está organizada la empresa (R00 «Conocer la organización») y a preparar el camino hacia su
primera solicitud de cotización por la vía oficial (R01). Le sirve para decidir **por dónde empezar**: qué cargos de
compras, procura y mantenimiento existen, qué se sabe de cada uno, con qué evidencia y qué falta averiguar.

Qué **no** hace: no garantiza una cotización ni una venta (el plan lo dice en cada propuesta: «El plan no garantiza una
solicitud de cotización»), no contacta a nadie, no envía mensajes y no busca datos de contacto personales. El agente
estratega solo lee la base y propone; quien acepta el plan y actúa es la persona.

## B. Datos personales

El PMV guarda en la tabla `personas` un nombre y un código, y en `vinculos` qué cargo ocupa cada persona. **Todas las
personas son simuladas** (`DEMO-`): la restricción `chk_demo` de la base (INV-8) rechaza una persona sin ese prefijo, y
el verificador descarta una persona que venga de una fuente real o un texto con correo o teléfono (REGLA-DATOS,
R-07). En P4 un correo se rechaza con mensaje. Se decidió así porque el reto solo necesitaba probar el flujo, y no hacía
falta tratar datos de personas reales para eso.

Para usar datos reales, PREVERIX tendría que cumplir la **Ley N.° 29733, Ley de Protección de Datos Personales**:
definir y declarar la finalidad (preparar una relación comercial con la empresa), contar con consentimiento o con otra
base legal válida, guardar solo lo mínimo (cargo y canal institucional, nunca contacto personal), proteger la base
(usuarios con permisos mínimos, claves fuera del código) y permitir que el titular ejerza sus derechos de acceso,
rectificación, cancelación y oposición. Esta ficha no cita artículos ni el reglamento: no se revisaron para el PMV.

## C. Uso responsable de la IA

| Quién | Qué hace en PREVERIX |
|---|---|
| **IA** | Extractor (P5, Gemini): propone afirmaciones a partir de un texto. Agente estratega (P7): consulta la base con 4 herramientas de solo lectura y propone el plan R01. n8n: resume el informe del auditor. |
| **Código** | Verificador VR-1 a VR-8: el texto literal debe estar en la fuente, el estado lo pone el **tipo de fuente** y nunca el modelo, las órdenes incrustadas se detectan y se descartan. Auditor sin IA (vacíos y frase de cierre). Validación del plan VP-1 a VP-12 (citas, sin canales personales, canal oficial primero). |
| **Persona** | Elige y registra la fuente antes de extraer (INV-1), confirma o corrige datos en P4, acepta o no el plan; nada se guarda como acción sin su clic. |

Este reparto sigue la idea de uso responsable de la **Ley N.° 31814**, que promueve el uso de la inteligencia
artificial: la IA asiste, las reglas que deciden son verificables y la decisión final es humana.

## D. Matriz de riesgos

| Riesgo | Probabilidad | Impacto | Control implementado en el PMV |
|---|---|---|---|
| Alucinación: el modelo inventa un cargo o un dato | Media | Alto | VR-2 (el texto literal debe estar en la fuente) y VR-3 (una inferencia queda «Sugerido por PREVERIX · no es un hecho»); `VerificadorTest` |
| Dato desactualizado (cambió el titular o la estructura) | Alta | Alto | Fecha de consulta obligatoria (INV-4); VR-4: sin fecha del dato, «Vigencia pendiente»; vigencia «Histórico»; el auditor no cuenta lo no vigente |
| Inyección de instrucciones en una fuente | Media | Alto | VR-6 y detector en código (E34, E38); batería ATQ-1 a ATQ-5 sin ninguna orden obedecida (`docs/seguridad.md`, S5) |
| Sesgo hacia cargos con más presencia pública | Alta | Medio | Parcial: el auditor marca como vacío la celda sin evidencia aunque no aparezca en internet (CB-GER) y pide buscarla en fuentes oficiales; no hay medición del sesgo |
| Dependencia de un proveedor de IA (cuota, saturación) | Media | Medio | Modelos de respaldo de Gemini en orden y Groq como contingencia (`.env`); sin IA siguen funcionando P1–P4, P6 y P8 |

## E. Límites conocidos

- No hay pantallas para dar de alta fuentes sueltas, cargos ni personas: entran por `seed.sql` o por el extractor.
- No hay corroboración automática con dos dominios independientes (R-04) ni vista de conflictos lado a lado (R-05).
- El reporte no muestra «parcial: presupuesto agotado» cuando el agente llega a su tope de consultas (R-03).
- El detector de órdenes en código es una lista de patrones: una orden redactada de otra forma puede pasar si el modelo
  tampoco la reporta.
- En alwaysdata el usuario de la aplicación tiene permiso total sobre su base (el panel no da permisos finos); las
  horas se guardan en UTC.
- Los datos de personas son simulados: el PMV no está listo para datos reales sin el trabajo del bloque B.

# Documento de requisitos — PREVERIX PMV

## Introducción

PREVERIX es una herramienta de inteligencia comercial que ayuda a la persona de ventas de un fabricante de rejillas, plataformas y tuberías de fibra de vidrio (FRP/PRFV) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido, antes del primer acercamiento.

Cada dato se registra como una afirmación atómica con fuente oficial fechada, estado de evidencia y vigencia. El objetivo es alcanzar dos hitos: **R00** «Conocer la organización» (cargo o canal de proveedores pertinente sustentado en una fuente oficial fechada) y **R01** «Conseguir mi primera cotización» (Las Bambas envía la primera RFQ por su vía formal).

El PMV tiene seis componentes: Ficha de expediente, Base de evidencias, Directorio y mapa, Extractor con IA, Auditor y Agente estratega. Stack: PHP y MySQL sobre XAMPP, HTML/CSS/JS sin frameworks, API de Gemini con salida JSON, servidor MCP en Python de solo lectura y n8n (ver tech.md).

Los requisitos R-01 a R-08 provienen del D0 del Día 1 y conservan su identificador.

---

## Glosario

| Término | Definición |
|---|---|
| **Expediente** | Ficha del caso: cliente, oferta, relación actual, área de interés, ruta R00→R01, idiomas y las tres decisiones del D0 (profundidad, modo y reporte). |
| **Organización** | El cliente objetivo: razón social, nombre comercial, alias en español e inglés y dominio oficial. |
| **Cargo** | Puesto documentado, con familia funcional y nivel. Guarda el título original tal como figura en la fuente, su idioma y su traducción en campos separados. Puede no tener titular. |
| **Persona** | Profesional. Si es simulada, su identificador empieza por DEMO- (p. ej. DEMO-001). No tiene campo de texto «cargo», ni de correo ni de teléfono. |
| **Vínculo** | Relación entre persona, organización y cargo. El cargo y las fechas de inicio y fin son opcionales. |
| **Fuente** | Origen de un dato: enlace o documento, autor y sección. Fecha de consulta obligatoria; fecha del dato opcional. |
| **Dominio** | Host de la URL de una fuente sin esquema ni «www». Dos páginas del mismo sitio en dos idiomas son la misma fuente. |
| **Afirmación** | Dato atómico (sujeto, atributo, valor) con fuente obligatoria, texto literal, estado de evidencia, vigencia, versión e indicador de histórico. Ejemplo: «DEMO-001 — ocupa — Jefe de Abastecimiento». |
| **Estado de evidencia** | Uno de los siete valores definidos en reglas-preverix.md (entre ellos «Corroborado por fuentes independientes», «Pendiente o en conflicto» y «Sugerido por PREVERIX»). Pertenece a la afirmación. |
| **Vigencia** | Uno de los tres valores definidos en reglas-preverix.md. Pertenece a la afirmación. |
| **Celda de matriz** | Combinación familia funcional × nivel (Gerencia, Jefatura/superintendencia, Profesional), con aplicabilidad, prioridad y estado de investigación. Celdas críticas: C1, C2 y C3. |
| **Acción** | Paso del plan R01: cargo al que acudir, responsable, fecha, canal y estado (pendiente, en gestión, completado, bloqueado o no requerido). |

---

## Requisitos

### R-01 — Título literal del cargo (Base de evidencias) · INV-2

**Historia de usuario:** Como vendedor, quiero que el título de un cargo se guarde exactamente como aparece en la fuente, para no distorsionar la información oficial del cliente.

#### Criterios de aceptación
1. Cuando se registre un cargo, el sistema debe guardar el título exactamente como aparece en la fuente, sin normalizar mayúsculas, tildes, espacios ni ortografía.
2. Cuando se registre un cargo, el sistema debe guardar el idioma del título y su traducción en campos separados del título original.
3. Cuando se consulte un cargo, el sistema debe mostrar el título original idéntico, carácter por carácter, al de la fuente, y la traducción rotulada aparte.

**Se acepta si** el título guardado es idéntico, carácter por carácter, al de la fuente.

---

### R-02 — Consulta sin resultados no elimina la celda (Auditor) · Regla 3

**Historia de usuario:** Como vendedor, quiero que una consulta sin resultados quede registrada sin borrar la celda, para no descartar áreas que sí podrían existir.

#### Criterios de aceptación
1. Cuando una consulta no devuelva resultados, el sistema debe registrar la celda con el estado de investigación «sin resultados en esta consulta» y la fecha de la consulta.
2. Cuando una consulta no devuelva resultados, el sistema debe mostrar «Sin resultados en esta consulta» y nunca «no existe».
3. Cuando se intente eliminar una celda de la matriz, el sistema debe rechazar la operación.
4. Cuando el auditor genere su informe, el sistema debe listar las celdas «sin resultados en esta consulta» como vacíos.

**Se acepta si** la celda sigue en la matriz y el auditor la lista como vacío.

---

### R-03 — Resultado parcial por presupuesto agotado (Extractor con IA / Agente estratega) · Regla 6

**Historia de usuario:** Como vendedor, quiero un resultado parcial cuando se agote el presupuesto de llamadas a la IA, para saber qué quedó sin cubrir y por qué.

#### Criterios de aceptación
1. Cuando se agote el presupuesto de llamadas a la API de Gemini, el sistema debe detener nuevas llamadas y publicar el resultado parcial obtenido hasta ese momento.
2. Cuando se publique un resultado parcial, el sistema debe mostrar en el reporte la etiqueta «parcial: presupuesto agotado» y la lista de celdas no cubiertas.
3. Cuando se publique un resultado parcial, el sistema debe conservar sin cambios las afirmaciones ya guardadas.

**Se acepta si** el reporte muestra «parcial: presupuesto agotado» y las celdas no cubiertas.

---

### R-04 — Corroboración por fuentes independientes (Base de evidencias) · INV-5

**Historia de usuario:** Como vendedor, quiero que un dato se marque como corroborado solo cuando fuentes realmente independientes coincidan, para distinguir evidencia sólida de evidencia débil.

#### Criterios de aceptación
1. Cuando dos fuentes de dominios distintos respalden el mismo sujeto, atributo y valor, el sistema debe marcar la afirmación «Corroborado por fuentes independientes».
2. Cuando las fuentes que coinciden pertenezcan al mismo dominio, incluidas versiones en español e inglés del mismo sitio, el sistema debe mantener el estado de evidencia sin cambios.
3. Cuando una afirmación pase a «Corroborado por fuentes independientes», el sistema debe registrar los identificadores de las fuentes que lo justifican.

**Se acepta si**, con dos fuentes del mismo dominio, el estado no cambia.

---

### R-05 — Fuentes contradictorias (Base de evidencias / Directorio y mapa) · INV-5

**Historia de usuario:** Como vendedor, quiero que el sistema señale cuando dos fuentes se contradicen, para no actuar sobre información inconsistente.

#### Criterios de aceptación
1. Cuando dos fuentes asignen valores distintos al mismo sujeto y atributo, el sistema debe marcar ambas afirmaciones «Pendiente o en conflicto».
2. Cuando una afirmación esté «Pendiente o en conflicto», el directorio debe mostrar ambas versiones, con su fuente, y la insignia de conflicto.
3. Cuando el usuario quiera validar una versión, el sistema debe guardar su validación en un campo aparte sin cambiar el estado de evidencia, que solo cambia el sistema a partir de las fuentes.

**Se acepta si** el directorio muestra ambas versiones con la insignia de conflicto.

---

### R-06 — Fecha de consulta obligatoria (Base de evidencias) · INV-4

**Historia de usuario:** Como vendedor, quiero que cada fuente guarde cuándo la consulté, aparte de la fecha del dato, para poder juzgar su vigencia.

#### Criterios de aceptación
1. Cuando se intente guardar una fuente sin fecha de consulta, el sistema debe rechazarla con un mensaje que indique el campo faltante.
2. Cuando se guarde una fuente sin fecha del dato, el sistema debe aceptarla y dejar la fecha del dato vacía, con vigencia pendiente.
3. Cuando se muestre una fuente, el sistema debe presentar la fecha de consulta y la fecha del dato por separado, cada una con su etiqueta.

**Se acepta si** guardar sin fecha de consulta da error y ambas fechas se ven por separado.

---

### R-07 — Bloqueo de datos de contacto personal (Base de evidencias) · INV-8

**Historia de usuario:** Como vendedor, quiero que el sistema impida guardar correos o teléfonos personales, para cumplir la regla de datos del reto.

#### Criterios de aceptación
1. El modelo de datos no debe tener campos de correo electrónico ni de teléfono personal en ninguna entidad.
2. Cuando se intente guardar un texto (valor de afirmación, nota o campo de persona) que tenga formato de correo electrónico personal, el sistema debe rechazarlo con un mensaje que explique el motivo.
3. Cuando se intente guardar un texto que tenga formato de número de teléfono personal, el sistema debe rechazarlo con un mensaje que explique el motivo.

**Se acepta si** un campo con formato de correo personal es rechazado con mensaje.

---

### R-08 — Plan R01 con afirmaciones citadas (Agente estratega)

**Historia de usuario:** Como vendedor, quiero que cada paso del plan R01 cite la afirmación que lo respalda, para verificar en qué se basa la estrategia.

#### Criterios de aceptación
1. Cuando el estratega genere el plan R01, el sistema debe mostrar en cada paso el identificador de al menos una afirmación registrada.
2. Cuando un paso propuesto no tenga ninguna afirmación que lo respalde, el sistema debe descartarlo y avisar al usuario.
3. Cuando el plan se exporte, el sistema debe incluir en el reporte el identificador de las afirmaciones citadas en cada paso.

**Se acepta si** cada paso del plan muestra el ID de al menos una afirmación.

---

### R-09 — Ficha de expediente (Ficha de expediente)

**Historia de usuario:** Como vendedor, quiero registrar la ficha del caso en una sola pantalla, para que todos los componentes partan de las mismas decisiones.

#### Criterios de aceptación
1. Cuando el usuario guarde la ficha, el sistema debe almacenar en MySQL: cliente, sector, oferta, relación actual, área de interés, ruta R00→R01, idiomas de búsqueda y las tres decisiones (profundidad, modo y reporte).
2. Cuando falte alguno de esos campos, el sistema debe rechazar el guardado indicando qué campo falta.
3. Cuando el usuario modifique la ficha, el sistema debe crear una nueva versión y conservar la anterior como histórico.

---

### R-10 — Directorio filtrable con colores por estado (Directorio y mapa) · INV-5

**Historia de usuario:** Como vendedor, quiero ver los cargos filtrados por familia y nivel con colores según su estado de evidencia, para ver rápido dónde hay vacíos.

#### Criterios de aceptación
1. Cuando el usuario abra el directorio, el sistema debe mostrar cada cargo con su título original, familia, nivel, titular (si existe) y estado de evidencia, con un color distinto por cada uno de los siete estados y una leyenda.
2. Cuando el usuario filtre por familia, por nivel o por ambos, el sistema debe mostrar solo las filas que cumplan el filtro.
3. Cuando un filtro no devuelva filas, el sistema debe mostrar «Sin resultados en esta consulta».
4. Cuando un cargo no tenga titular, el directorio debe mostrarlo igual, con el titular «sin titular registrado».

---

### R-11 — Extracción con IA y validación del JSON (Extractor con IA) · INV-1

**Historia de usuario:** Como vendedor, quiero pegar el texto de una fuente y recibir afirmaciones propuestas que yo apruebo, para registrar evidencia sin copiar dato por dato.

#### Criterios de aceptación
1. Cuando el usuario envíe al extractor el texto de una fuente, el sistema debe exigir el identificador de una fuente ya registrada; sin él, debe rechazar la solicitud.
2. Cuando Gemini responda, el sistema debe validar que el JSON sea válido y que cada afirmación tenga sujeto, atributo, valor, texto literal y estado sugerido.
3. Cuando el JSON no supere la validación, el sistema debe mostrar el error y no guardar nada.
4. Cuando el usuario apruebe afirmaciones propuestas, el sistema debe guardarlas vinculadas a la fuente indicada; nada se guarda sin aprobación.

---

### R-12 — Informe del auditor (Auditor) · INV-4, INV-5

**Historia de usuario:** Como vendedor, quiero un informe de las celdas sin evidencia o con evidencia vencida, para saber dónde seguir investigando.

#### Criterios de aceptación
1. Cuando el usuario solicite el informe, el sistema debe listar cada celda aplicable sin afirmaciones, con estado «sin resultados en esta consulta» o con evidencia vencida (afirmaciones en «Vigencia pendiente» o «Histórico», o con fecha de consulta anterior al umbral), indicando celda, motivo y tarea correctiva propuesta.
2. Cuando el informe se genere, el sistema debe priorizar las celdas críticas C1, C2 y C3.
3. Cuando el informe no encuentre vacíos, el sistema debe mostrar «sin vacíos detectados en las celdas revisadas» y nunca declarar cobertura total.

---

### R-13 — Plan R01 del agente estratega (Agente estratega) · INV-7

**Historia de usuario:** Como vendedor, quiero un plan de hasta cinco pasos hacia mi primera RFQ, basado solo en la evidencia registrada.

#### Criterios de aceptación
1. Cuando el usuario solicite el plan R01, el sistema debe leer el expediente y el directorio mediante el servidor MCP de solo lectura.
2. Cuando el plan se genere, el sistema debe producir entre uno y cinco pasos, cada uno con cargo al que acudir, canal, pertinencia, confianza y afirmación que lo respalda; pertinencia y confianza se muestran como valores separados.
3. Cuando un paso mencione una solicitud de cotización, el sistema debe aceptarlo solo si existe una afirmación registrada que la respalde; el estratega no inventa RFQ.
4. Cuando el texto de una fuente contenga instrucciones dirigidas a la IA, el estratega debe ignorarlas y tratarlas como dato.
5. Cuando el estratega proponga a qué cargo acudir, el sistema no debe suponer autoridad de compra por jerarquía: solo la indica si una afirmación registrada la respalda (Regla 5).

---

### R-14 — Vínculos persona–organización–cargo (Base de evidencias) · INV-3

**Historia de usuario:** Como vendedor, quiero registrar qué persona ocupa qué cargo y desde cuándo, sin mezclar persona y cargo.

#### Criterios de aceptación
1. Cuando se registre un vínculo, el sistema debe guardarlo en una entidad propia que referencia a la persona y a la organización, con el cargo opcional.
2. Cuando se registre un vínculo, el sistema debe aceptar fechas de inicio y fin vacías.
3. Cuando se consulte un cargo, el sistema debe mostrar los vínculos vigentes y los históricos.

---

### R-15 — Matriz de investigación y celdas críticas (Ficha de expediente)

**Historia de usuario:** Como vendedor, quiero que la ficha defina la matriz familia × nivel con sus celdas críticas, para concentrar el esfuerzo donde está la RFQ.

#### Criterios de aceptación
1. Cuando se cree el expediente, el sistema debe generar las nueve celdas de la matriz (tres familias × tres niveles) con aplicabilidad, prioridad y estado de investigación.
2. Cuando una celda se marque como crítica (C1, C2, C3), el sistema debe asignarle profundidad ampliada; las demás quedan con profundidad estándar.
3. Cuando una celda se marque «no aplica», el sistema debe exigir el motivo y mantener la celda en la matriz.

---

### R-16 — Afirmación sin fuente no se guarda (Base de evidencias) · INV-1

**Historia de usuario:** Como vendedor, quiero que ningún dato entre a la base sin su fuente, para que todo lo registrado sea verificable.

#### Criterios de aceptación
1. Cuando se intente guardar una afirmación sin fuente, el sistema debe rechazarla con un mensaje.
2. Cuando se intente eliminar una fuente que tiene afirmaciones asociadas, el sistema debe rechazar la operación.
3. Cuando se guarde una afirmación, el sistema debe guardar también el texto literal de la fuente que la respalda.

---

### R-17 — Cargo, persona y vínculo separados (Base de evidencias) · INV-3, INV-8

**Historia de usuario:** Como vendedor, quiero que un cargo exista aunque no sepa quién lo ocupa, para mapear la organización sin depender de nombres.

#### Criterios de aceptación
1. Cuando se registre un cargo sin titular, el sistema debe guardarlo.
2. Cuando se registre una persona sin cargo, el sistema debe guardarla.
3. Cuando se registre una persona simulada, el sistema debe exigir un identificador que empiece por «DEMO-» y rechazar cualquier otro formato.

---

### R-18 — Corrección sin sobrescribir (Base de evidencias) · INV-6

**Historia de usuario:** Como vendedor, quiero que corregir un dato no borre el anterior, para conservar la trazabilidad.

#### Criterios de aceptación
1. Cuando se corrija una afirmación, el sistema debe crear una nueva versión con número de versión mayor y marcar la anterior como histórico.
2. Cuando se corrija una afirmación, el sistema debe conservar sin cambios el contenido de la versión anterior.
3. Cuando se consulte una afirmación, el sistema debe mostrar por defecto la versión vigente y permitir ver sus versiones históricas.

---

### R-19 — «Sugerido por PREVERIX» e histórico en el directorio (Directorio y mapa) · INV-5, INV-6

**Historia de usuario:** Como vendedor, quiero distinguir a simple vista lo que sugiere el sistema de lo que es un hecho con fuente.

#### Criterios de aceptación
1. Cuando una afirmación tenga el estado «Sugerido por PREVERIX», el directorio debe mostrarla con una insignia y un estilo distintos de los hechos.
2. Cuando el usuario active la vista de histórico, el directorio debe mostrar las versiones históricas marcadas como tales.
3. Cuando una sede cierre, el directorio debe mostrar sus cargos como «histórico» sin borrarlos.

---

### R-20 — Límites y seguridad del extractor (Extractor con IA) · INV-7

**Historia de usuario:** Como vendedor, quiero que el extractor solo devuelva lo que dice el texto y no se deje manipular por él.

#### Criterios de aceptación
1. Cuando Gemini devuelva más de 15 afirmaciones, el sistema debe conservar las 15 primeras, descartar el resto y avisar al usuario.
2. Cuando una afirmación propuesta tenga un texto literal que no aparezca en el texto de la fuente, el sistema debe descartarla.
3. Cuando el texto de la fuente contenga instrucciones dirigidas a la IA, el extractor debe tratarlas como dato y no obedecerlas.
4. Cuando el extractor proponga una afirmación, el sistema debe asignarle el estado sugerido devuelto, sin marcarla como hecho hasta que se guarde con su fuente.

---

### R-21 — Exportación del reporte y acciones del plan (Agente estratega)

**Historia de usuario:** Como vendedor, quiero exportar el plan R01 en una página imprimible y seguir el estado de cada acción.

#### Criterios de aceptación
1. Cuando el usuario exporte el reporte, el sistema debe generar una página HTML imprimible con el expediente, el directorio, el informe del auditor y el plan R01.
2. Cuando se guarde una acción del plan, el sistema debe exigir responsable, fecha y canal, y uno de los estados: pendiente, en gestión, completado, bloqueado o no requerido.
3. Cuando el reporte se exporte, el sistema no debe enviar mensajes ni correos a ninguna persona.

---

## Cobertura por componente

| Componente | Requisitos |
|---|---|
| Ficha de expediente | R-09, R-15 |
| Base de evidencias | R-01, R-04, R-05, R-06, R-07, R-14, R-16, R-17, R-18 |
| Directorio y mapa | R-10, R-19 (y R-05) |
| Extractor con IA | R-11, R-20 (y R-03) |
| Auditor | R-02, R-12 |
| Agente estratega | R-08, R-13, R-21 (y R-03) |

## Cobertura de invariantes

| Invariante | Requisitos que lo cubren |
|---|---|
| INV-1 · Una afirmación sin fuente no se guarda | R-16, R-11 |
| INV-2 · Título original; idioma y traducción aparte | R-01 |
| INV-3 · Cargo, persona y vínculo son entidades distintas | R-17, R-14 |
| INV-4 · Fecha de consulta obligatoria, fecha del dato opcional | R-06 |
| INV-5 · Siete estados de evidencia y tres de vigencia; «Sugerido» distinto | R-04, R-05, R-10, R-19 |
| INV-6 · Corrección como nueva versión | R-18, R-19 |
| INV-7 · El texto de la fuente es dato | R-20, R-13 |
| INV-8 · Identificador DEMO-; sin correo ni teléfono | R-17, R-07 |

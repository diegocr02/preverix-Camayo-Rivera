# ADR-002 — Cómo se implementa el historial que no sobrescribe (INV-6)

- **Estado:** aceptada
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-09, R-18, R-19 · **Invariante:** INV-6

## Contexto

La información sobre la organización de Las Bambas cambia: un superintendente de abastecimiento puede ser reemplazado, una sede puede cerrar (ambigüedad 5 del D0) o una fuente nueva puede contradecir a una anterior. INV-6 exige que una corrección no sobrescriba: debe crear una nueva versión y dejar la anterior como histórico. Eso permite explicar por qué el plan R01 recomendó algo en una fecha determinada y auditar qué cambió. El PMV usa MySQL sobre XAMPP, sin frameworks ni herramientas externas de auditoría.

## Decisión

Las correcciones se implementan como **versionado por filas en la misma tabla**:

- `afirmaciones` (y `expedientes`) tienen `version INT NOT NULL`, `version_anterior_id INT NULL` (FK a la misma tabla) y `es_historico TINYINT(1) NOT NULL DEFAULT 0`.
- Corregir es una transacción PHP: `INSERT` de la nueva fila con `version = anterior + 1` y `version_anterior_id = anterior.id`, y luego `UPDATE ... SET es_historico = 1` sobre la anterior. Es el único `UPDATE` permitido.
- Un trigger `BEFORE UPDATE` rechaza cambios en `valor`, `atributo`, `texto_literal` y `fuente_id`; un trigger `BEFORE DELETE` rechaza borrar afirmaciones.
- Las consultas normales filtran `es_historico = 0`; el directorio tiene una vista «Ver histórico» (R-19).

## Alternativas descartadas

| Alternativa | Por qué se descartó |
|---|---|
| `UPDATE` directo con columna `modificado_en` | Pierde el valor anterior; incumple INV-6 de forma directa. |
| Tabla espejo `afirmaciones_historico` llenada por trigger | Duplica la estructura en dos tablas que deben mantenerse iguales; las citas del plan R01 (`acciones.afirmacion_id`) quedarían apuntando a filas que se mueven de tabla. |
| Event sourcing (solo guardar eventos y reconstruir el estado) | Demasiado complejo para un PMV en PHP sin frameworks y para tres días de construcción; dificulta las consultas del directorio y del servidor MCP. |
| Tablas temporales del sistema (`WITH SYSTEM VERSIONING`) | Solo existe en MariaDB (el motor que trae XAMPP) y no en MySQL; ataría el diseño a ese motor y el servidor MCP tendría que conocer la sintaxis temporal. |

## Consecuencias

- **Positivas:** todas las versiones conviven en una tabla y se consultan con SQL simple; las acciones del plan R01 citan un `afirmacion_id` que nunca desaparece; el servidor MCP solo necesita filtrar `es_historico = 0`.
- **Negativas:** la tabla crece con cada corrección; toda consulta debe acordarse de filtrar `es_historico = 0` (se centraliza en vistas o funciones PHP); el recálculo de estado de evidencia debe ignorar las versiones históricas.
- **Seguimiento:** el Día 3 incluye una prueba que corrige una afirmación y comprueba que existen dos filas, la anterior con `es_historico = 1` y su contenido intacto.

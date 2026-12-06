# ADR-001 — Dónde se hace cumplir INV-1 (una afirmación sin fuente no se guarda)

- **Estado:** aceptada
- **Fecha:** 2026-12-05
- **Requisitos relacionados:** R-11, R-16 · **Invariante:** INV-1

## Contexto

En PREVERIX todo dato sobre Las Bambas es una afirmación, y su valor comercial depende de que se pueda verificar: R00 solo se cumple con un cargo o canal «sustentado en una fuente oficial fechada». Las afirmaciones pueden entrar por tres caminos: el formulario de la pantalla P2, el extractor con IA (P4), que propone afirmaciones a partir del texto de una fuente, y correcciones que crean nuevas versiones (INV-6). Si cualquiera de esos caminos deja pasar una afirmación sin fuente, el directorio y el plan R01 se apoyarían en datos no verificables. Además, la base de datos también la leen el servidor MCP y el reporte, de modo que un registro sin fuente contaminaría todos los componentes.

## Decisión

INV-1 se hace cumplir **en ambas capas**:

1. **Base de datos (garantía final):** `afirmaciones.fuente_id INT NOT NULL` con `FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT`. Ninguna afirmación puede existir sin una fuente real, y una fuente con afirmaciones no se puede borrar. Un trigger `BEFORE UPDATE` impide cambiar `fuente_id`.
2. **Aplicación PHP (experiencia de usuario):** `api/afirmaciones/` y `api/ia/extractor-disparar` rechazan la solicitud si falta `fuente_id` o si no existe, con un mensaje claro («Toda afirmación necesita una fuente registrada»), antes de llegar a MySQL. El extractor no puede ni siquiera ejecutarse sin una fuente elegida.

## Alternativas descartadas

| Alternativa | Por qué se descartó |
|---|---|
| Solo en la base de datos | Garantiza el invariante, pero el usuario vería errores técnicos de MySQL (código 1048/1452) en vez de un mensaje útil, y el extractor gastaría llamadas a Gemini antes de fallar al guardar. |
| Solo en la aplicación | Un error de programación, un script de carga (`seed.sql`) o una llamada directa al endpoint podrían saltarse la validación. Un invariante que depende de que ningún desarrollador se equivoque no es un invariante. |
| Permitir afirmaciones «sin fuente» en estado borrador | Abre una puerta para que datos sin respaldo lleguen al directorio y al plan R01; contradice la Regla 1 del reto. Las propuestas del extractor se mantienen en memoria hasta su aprobación, no en la tabla. |

## Consecuencias

- **Positivas:** el invariante se cumple aunque falle una capa; el auditor y el estratega pueden asumir que toda afirmación tiene fuente; los mensajes al usuario son claros.
- **Negativas:** la regla se escribe dos veces (SQL y PHP) y hay que mantenerlas alineadas; el usuario debe registrar la fuente antes de cualquier afirmación, lo que agrega un paso en P2 y P4.
- **Seguimiento:** el Día 3 incluye una prueba que intenta insertar una afirmación sin `fuente_id` directamente en MySQL y otra vía el endpoint; ambas deben fallar.

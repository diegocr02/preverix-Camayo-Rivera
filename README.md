# PREVERIX — Especificación del PMV

«Mejor prever que corregir» · Reto PREVERIX, Día 2: especificar y diseñar

**Autor:** Camayo Rivera Diego (trabajo individual)
Inteligencia Artificial, VI ciclo · Universidad Nacional de Cañete · 2026-II

## El PMV en cinco líneas

1. PREVERIX ayuda a la persona de ventas de un fabricante de rejillas, plataformas y tuberías de fibra de vidrio (FRP/PRFV) a conocer la organización de Minera Las Bambas, a la que nunca le ha vendido.
2. Cada dato se guarda como una afirmación con fuente oficial fechada, estado de evidencia y vigencia; nada se guarda sin fuente y nada se sobrescribe.
3. Un extractor con Gemini propone afirmaciones a partir del texto de una fuente; un auditor señala las celdas de la matriz sin evidencia o con evidencia vencida.
4. Un agente estratega, que lee los datos mediante un servidor MCP de solo lectura, propone un plan R01 de hasta cinco pasos que cita la evidencia de cada paso.
5. El objetivo es R00 (cargo o canal de proveedores identificado con fuente) y R01 (primera RFQ recibida por la vía formal).

## Documentos del repositorio

| Documento | Enlace |
|---|---|
| D0 corregido | [docs/D0.pdf](docs/D0.pdf) |
| Steering: producto | [.kiro/steering/product.md](.kiro/steering/product.md) |
| Steering: tecnología | [.kiro/steering/tech.md](.kiro/steering/tech.md) |
| Steering: estructura | [.kiro/steering/structure.md](.kiro/steering/structure.md) |
| Steering: reglas e invariantes | [.kiro/steering/reglas-preverix.md](.kiro/steering/reglas-preverix.md) |
| Requisitos | [.kiro/specs/preverix-pmv/requirements.md](.kiro/specs/preverix-pmv/requirements.md) |
| Diseño | [.kiro/specs/preverix-pmv/design.md](.kiro/specs/preverix-pmv/design.md) |
| Tareas | [.kiro/specs/preverix-pmv/tasks.md](.kiro/specs/preverix-pmv/tasks.md) |
| ADR-001 · Dónde se cumple INV-1 | [docs/adr/ADR-001-inv1-cumplimiento.md](docs/adr/ADR-001-inv1-cumplimiento.md) |
| ADR-002 · Historial sin sobrescribir | [docs/adr/ADR-002-historial-versiones.md](docs/adr/ADR-002-historial-versiones.md) |
| Validación | [docs/validacion.md](docs/validacion.md) |

## Stack

PHP y MySQL sobre XAMPP · HTML, CSS y JavaScript sin frameworks · API de Gemini (JSON) · servidor MCP en Python de solo lectura · n8n · diagramas en Mermaid. Las claves de API van en `.env`, que está excluido por `.gitignore`.

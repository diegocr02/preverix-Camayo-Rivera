---
inclusion: always
---
# Estructura y convenciones

## Carpetas del proyecto

```
preverix-Camayo-Rivera/
├─ .kiro/            steering y especificación
├─ docs/             D0, validación y ADR
├─ public/           index.php, CSS y JS (front)
│  ├─ css/
│  └─ js/
├─ views/            vistas PHP de las seis pantallas (P1–P6)
├─ api/              endpoints PHP (extractor, auditor, estratega, CRUD)
├─ includes/         conexión PDO, validaciones y utilidades PHP
├─ sql/              schema.sql y datos de demostración (seed.sql)
├─ mcp/              servidor MCP en Python (solo lectura)
├─ n8n/              flujos exportados en JSON
└─ .env.example      variables sin valores reales
```

## Convenciones de nombres
- Archivos PHP y JS: minúsculas con guion bajo (`extractor_api.php`, `directorio.js`).
- Tablas MySQL: snake_case en plural y en español (`organizaciones`, `cargos`, `personas`, `vinculos`,
  `fuentes`, `afirmaciones`, `expedientes`, `celdas_matriz`, `acciones`).
- Campos: snake_case en español; clave primaria `id`; claves foráneas `<entidad>_id` (por ejemplo `fuente_id`).
- Fechas: tipo DATE o DATETIME, con nombres `fecha_consulta`, `fecha_dato`, `creado_en`.
- Estados: columnas ENUM con los valores exactos definidos en reglas-preverix.md.
- Identificadores: requisitos R-01, R-02…; invariantes INV-1 a INV-8; celdas críticas C1, C2, C3;
  afirmaciones AF-0001…
- Personas simuladas: identificador que empieza por `DEMO-` (por ejemplo `DEMO-001`).

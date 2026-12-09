-- =====================================================================
-- PREVERIX PMV · database/migracion_dia5.sql · Día 5 · Agentes y orquestación
-- Aplica sobre la base del Día 4 SIN borrar datos.
-- (Una instalación nueva no la necesita: schema.sql y seed.sql ya la incluyen.)
-- Enmiendas a design.md: E21–E26 (ver docs/bitacora-dia5.md).
-- El usuario preverix_mcp ya tiene SELECT sobre preverix.*: puede leer las tablas nuevas y no escribirlas.
-- =====================================================================
USE preverix;
SET NAMES utf8mb4;

-- E21 · Consultas previstas de la matriz (D0, sección F). El auditor las incluye en la tarea correctiva.
ALTER TABLE celdas_matriz
  ADD COLUMN consulta_es VARCHAR(255) NULL AFTER fecha_ultima_consulta,
  ADD COLUMN consulta_en VARCHAR(255) NULL AFTER consulta_es;
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" jefe de abastecimiento',
                         consulta_en = '"Las Bambas" supply head'                      WHERE codigo_critico = 'C1';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" comprador materiales',
                         consulta_en = '"Las Bambas" materials buyer'                  WHERE codigo_critico = 'C2';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" superintendente mantenimiento planta',
                         consulta_en = '"Las Bambas" plant maintenance superintendent' WHERE codigo_critico = 'C3';

-- E22 · Planes R01 propuestos por el agente estratega. El modelo propone; el código valida; la persona acepta.
CREATE TABLE planes_r01 (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id  INT NOT NULL,
  prompt_version VARCHAR(50)  NOT NULL,
  modelo         VARCHAR(80)  NOT NULL,
  plan_json      LONGTEXT     NOT NULL,
  estado         ENUM('propuesto','rechazado','aceptado') NOT NULL,
  errores        TEXT         NULL,              -- motivos del rechazo de la validación en código
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  aceptado_en    DATETIME     NULL,
  CONSTRAINT fk_plan_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id),
  CONSTRAINT chk_plan_aceptado CHECK (estado <> 'aceptado' OR aceptado_en IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- E23 · Acciones de un plan aceptado (5 a 8 pasos). Las guarda la aplicación, nunca el agente.
CREATE TABLE plan_acciones (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  plan_id              INT NOT NULL,
  paso                 TINYINT      NOT NULL,
  accion               VARCHAR(500) NOT NULL,
  cargo_o_canal        VARCHAR(255) NOT NULL,
  cargo_id             INT NULL,
  pertinencia          ENUM('alta','media','baja') NOT NULL,           -- utilidad del paso para vender FRP
  confianza            ENUM('Confirmado por el cliente',
                            'Declarado por el profesional',
                            'Corroborado por fuentes independientes',
                            'Reportado por tercero',
                            'Sugerido por PREVERIX',
                            'Pendiente o en conflicto',
                            'Validado por el usuario') NOT NULL,         -- sale del estado de evidencia citado
  afirmaciones_citadas VARCHAR(500) NOT NULL,                          -- códigos separados por coma
  es_verificacion      TINYINT(1)   NOT NULL,
  simulado             TINYINT(1)   NOT NULL,
  estado               ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido')
                       NOT NULL DEFAULT 'pendiente',
  CONSTRAINT fk_pa_plan  FOREIGN KEY (plan_id)  REFERENCES planes_r01(id),
  CONSTRAINT fk_pa_cargo FOREIGN KEY (cargo_id) REFERENCES cargos(id),
  CONSTRAINT uq_pa_paso  UNIQUE (plan_id, paso),
  CONSTRAINT chk_pa_paso CHECK (paso BETWEEN 1 AND 8),
  CONSTRAINT chk_pa_cita CHECK (CHAR_LENGTH(TRIM(afirmaciones_citadas)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- E24 · Informes que guarda el flujo de n8n (texto como DATO, nunca como instrucción; máximo 1000 caracteres).
CREATE TABLE informes (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  origen    VARCHAR(30)   NOT NULL DEFAULT 'n8n',
  texto     VARCHAR(1000) NOT NULL,
  vacios    INT           NULL,
  creado_en DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_inf_texto CHECK (CHAR_LENGTH(TRIM(texto)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- E25 · Conversación con el agente estratega: pregunta, respuesta y llamadas a herramientas (transcripción de A3–A5).
CREATE TABLE agente_mensajes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  sesion         VARCHAR(40)  NOT NULL,
  pregunta       TEXT         NOT NULL,
  respuesta      MEDIUMTEXT   NULL,
  herramientas   MEDIUMTEXT   NULL,            -- JSON: [{nombre, argumentos, resultado}]
  modelo         VARCHAR(80)  NULL,
  prompt_version VARCHAR(50)  NULL,
  plan_id        INT NULL,
  error          VARCHAR(500) NULL,
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_am_plan FOREIGN KEY (plan_id) REFERENCES planes_r01(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

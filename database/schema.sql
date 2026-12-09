-- =====================================================================
-- PREVERIX PMV · database/schema.sql · Día 3
-- MySQL / MariaDB (XAMPP) · InnoDB · utf8mb4
-- Nueve entidades del diseño (design.md §2) + extracciones y descartes (Día 4, E12–E13)
-- + planes_r01, plan_acciones, informes y agente_mensajes (Día 5, E21–E25):
--   organizaciones, expedientes, celdas_matriz, cargos, personas,
--   vinculos, fuentes, afirmaciones, acciones
-- Los invariantes INV-1..INV-6 e INV-8 se hacen cumplir AQUÍ, en la base.
-- (INV-7 se prueba el Día 4.)
-- =====================================================================

DROP DATABASE IF EXISTS preverix;
CREATE DATABASE preverix CHARACTER SET utf8mb4;
USE preverix;

-- ---------------------------------------------------------------------
-- 1. ORGANIZACIONES (real: datos tomados de fuentes oficiales)
-- ---------------------------------------------------------------------
CREATE TABLE organizaciones (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  razon_social     VARCHAR(200) NOT NULL,
  nombre_comercial VARCHAR(200) NULL,
  alias_es         VARCHAR(200) NULL,
  alias_en         VARCHAR(200) NULL,
  dominio_oficial  VARCHAR(255) NOT NULL,
  CONSTRAINT chk_org_razon CHECK (CHAR_LENGTH(TRIM(razon_social)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. EXPEDIENTES (ficha del caso, P1)
-- ---------------------------------------------------------------------
CREATE TABLE expedientes (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id      INT NOT NULL,
  cliente              VARCHAR(200) NOT NULL,
  pais                 VARCHAR(100) NOT NULL,
  sector               VARCHAR(100) NULL,
  oferta               VARCHAR(300) NOT NULL,
  relacion_actual      VARCHAR(200) NULL,
  area_interes         VARCHAR(300) NULL,
  objetivo             VARCHAR(300) NOT NULL,
  ruta                 VARCHAR(100) NULL,
  idiomas              VARCHAR(50)  NULL,
  decision_profundidad ENUM('ampliada_criticas','estandar') NOT NULL,
  decision_modo        ENUM('desde_cero','actualizacion')   NOT NULL,
  decision_reporte     ENUM('html_imprimible')              NOT NULL,
  version              INT NOT NULL DEFAULT 1,
  es_historico         TINYINT(1) NOT NULL DEFAULT 0,
  creado_en            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_exp_org FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id),
  -- campos obligatorios de P1: cliente, país, oferta y objetivo (no vacíos)
  CONSTRAINT chk_exp_obligatorios CHECK (
    CHAR_LENGTH(TRIM(cliente)) > 0 AND CHAR_LENGTH(TRIM(pais)) > 0 AND
    CHAR_LENGTH(TRIM(oferta))  > 0 AND CHAR_LENGTH(TRIM(objetivo)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. CELDAS_MATRIZ (familia × nivel, sección F del D0)
-- ---------------------------------------------------------------------
CREATE TABLE celdas_matriz (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id         INT NOT NULL,
  familia               ENUM('compras_bienes','procura_proyectos','usuario_tecnico') NOT NULL,
  nivel                 ENUM('gerencia','jefatura','profesional') NOT NULL,
  codigo_critico        ENUM('C1','C2','C3') NULL,
  aplicabilidad         ENUM('aplica','no_aplica') NOT NULL DEFAULT 'aplica',
  motivo_no_aplica      VARCHAR(255) NULL,
  prioridad             ENUM('alta','media','baja') NULL,
  profundidad           ENUM('ampliada','estandar') NOT NULL DEFAULT 'estandar',
  estado_investigacion  ENUM('sin_investigar','en_investigacion','con_evidencia','sin_resultados')
                        NOT NULL DEFAULT 'sin_investigar',
  fecha_ultima_consulta DATE NULL,
  consulta_es           VARCHAR(255) NULL,   -- E21 (Día 5): consulta prevista en D0, la usa el auditor
  consulta_en           VARCHAR(255) NULL,
  CONSTRAINT fk_celda_exp FOREIGN KEY (expediente_id) REFERENCES expedientes(id),
  CONSTRAINT uq_celda UNIQUE (expediente_id, familia, nivel),
  CONSTRAINT chk_celda_motivo CHECK (aplicabilidad = 'aplica' OR motivo_no_aplica IS NOT NULL),
  CONSTRAINT chk_celda_critica CHECK (codigo_critico IS NULL OR profundidad = 'ampliada')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. CARGOS  (INV-2, INV-3, INV-8)
--   INV-2: titulo_original + idioma_titulo + titulo_traduccion (admite nulo)
--   INV-3: el cargo NO tiene referencia a persona: puede no tener titular
--   INV-8: un cargo simulado lleva código DEMO-
-- ---------------------------------------------------------------------
CREATE TABLE cargos (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  codigo             VARCHAR(30)  NOT NULL UNIQUE,
  es_simulado        TINYINT(1)   NOT NULL DEFAULT 1,
  organizacion_id    INT NOT NULL,
  celda_id           INT NULL,
  titulo_original    VARCHAR(255) NOT NULL,              -- INV-2 tal cual la fuente
  idioma_titulo      ENUM('es','en') NOT NULL,           -- INV-2
  titulo_traduccion  VARCHAR(255) NULL,                  -- INV-2 admite nulo
  familia_principal  ENUM('compras_bienes','procura_proyectos','usuario_tecnico') NOT NULL,
  familia_secundaria ENUM('compras_bienes','procura_proyectos','usuario_tecnico') NULL,
  nivel              ENUM('gerencia','jefatura','profesional') NOT NULL,
  estado_sede        ENUM('activa','historico') NOT NULL DEFAULT 'activa',
  CONSTRAINT fk_cargo_org   FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id),
  CONSTRAINT fk_cargo_celda FOREIGN KEY (celda_id) REFERENCES celdas_matriz(id),
  CONSTRAINT chk_cargo_titulo CHECK (CHAR_LENGTH(TRIM(titulo_original)) > 0),
  CONSTRAINT chk_cargo_demo CHECK (                       -- INV-8
    (es_simulado = 1 AND codigo LIKE 'DEMO-%') OR (es_simulado = 0 AND codigo NOT LIKE 'DEMO-%'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. PERSONAS  (INV-3, INV-8)
--   Sin columna de cargo (INV-3); sin correo ni teléfono (INV-8).
--   Regla de datos del Día 3: ninguna persona real entra a la base,
--   por eso toda persona es simulada y su código empieza por DEMO-.
-- ---------------------------------------------------------------------
CREATE TABLE personas (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  codigo          VARCHAR(30)  NOT NULL UNIQUE,
  nombre_mostrado VARCHAR(150) NOT NULL,
  es_simulada     TINYINT(1)   NOT NULL DEFAULT 1,
  CONSTRAINT chk_demo CHECK (es_simulada = 1 AND codigo LIKE 'DEMO-%')   -- INV-8
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. VINCULOS  (INV-3: cargo_id admite nulo -> persona sin cargo conocido)
-- ---------------------------------------------------------------------
CREATE TABLE vinculos (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  codigo          VARCHAR(30) NOT NULL UNIQUE,
  persona_id      INT NOT NULL,
  organizacion_id INT NOT NULL,
  cargo_id        INT NULL,                               -- INV-3
  fecha_inicio    DATE NULL,
  fecha_fin       DATE NULL,
  CONSTRAINT fk_vin_persona FOREIGN KEY (persona_id)      REFERENCES personas(id),
  CONSTRAINT fk_vin_org     FOREIGN KEY (organizacion_id) REFERENCES organizaciones(id),
  CONSTRAINT fk_vin_cargo   FOREIGN KEY (cargo_id)        REFERENCES cargos(id),
  CONSTRAINT chk_vin_demo CHECK (codigo LIKE 'DEMO-%')     -- INV-8: vincula personas simuladas
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7. FUENTES  (INV-4, INV-8)
--   INV-4: fecha_consulta obligatoria; fecha_dato admite nulo
--   INV-8: una fuente simulada lleva código DEMO-
-- ---------------------------------------------------------------------
CREATE TABLE fuentes (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  codigo          VARCHAR(30)  NOT NULL UNIQUE,
  es_simulada     TINYINT(1)   NOT NULL,
  tipo_fuente     ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL,  -- E11 · VR-4
  titulo          VARCHAR(255) NOT NULL,
  url_o_documento VARCHAR(500) NOT NULL,
  dominio         VARCHAR(255) NOT NULL,
  autor           VARCHAR(255) NULL,
  seccion         VARCHAR(255) NULL,
  idioma          CHAR(2) NULL,
  fecha_consulta  DATE NOT NULL,                          -- INV-4 obligatoria
  fecha_dato      DATE NULL,                              -- INV-4 opcional
  CONSTRAINT chk_fuente_demo CHECK (                       -- INV-8
    (es_simulada = 1 AND codigo LIKE 'DEMO-%') OR (es_simulada = 0 AND codigo NOT LIKE 'DEMO-%')),
  CONSTRAINT chk_fuente_fechas CHECK (fecha_dato IS NULL OR fecha_dato <= fecha_consulta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 7b. EXTRACCIONES (Día 4 · E12): cada ejecución del extractor
-- ---------------------------------------------------------------------
CREATE TABLE extracciones (
  id                       INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id                INT NOT NULL,
  prompt_version           VARCHAR(50)  NOT NULL,
  proveedor                VARCHAR(30)  NOT NULL,
  modelo                   VARCHAR(80)  NOT NULL,
  texto                    LONGTEXT     NOT NULL,
  respuesta_json           LONGTEXT     NULL,
  intentos                 TINYINT      NOT NULL DEFAULT 1,
  estado                   ENUM('completada','rechazada_esquema','error_api') NOT NULL,
  propuestas               INT NOT NULL DEFAULT 0,
  aceptadas                INT NOT NULL DEFAULT 0,
  descartadas              INT NOT NULL DEFAULT 0,
  instrucciones_detectadas TEXT NULL,
  error                    VARCHAR(500) NULL,
  creado_en                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ext_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 8. AFIRMACIONES  (INV-1, INV-5, INV-6, INV-8)
--   INV-1: fuente_id NOT NULL + FK
--   INV-5: ENUM de 7 estados de evidencia y 3 de vigencia (valores exactos)
--   INV-6: version + version_anterior_id + es_historico; triggers impiden
--          sobrescribir valor, atributo, texto literal, fuente o sujeto
-- ---------------------------------------------------------------------
CREATE TABLE afirmaciones (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  codigo              VARCHAR(30)  NOT NULL,
  fuente_id           INT NOT NULL,                       -- INV-1
  sujeto_tipo         ENUM('organizacion','cargo','persona','vinculo') NOT NULL,
  sujeto_id           INT NOT NULL,
  sujeto_texto        VARCHAR(255) NULL,                               -- E14
  atributo            VARCHAR(100) NOT NULL,
  valor               TEXT NOT NULL,
  texto_literal       TEXT NOT NULL,
  idioma              ENUM('es','en') NULL,                            -- E14 · INV-2
  traduccion_es       VARCHAR(255) NULL,                               -- E14 · INV-2
  estado_evidencia    ENUM('Confirmado por el cliente',
                           'Declarado por el profesional',
                           'Corroborado por fuentes independientes',
                           'Reportado por tercero',
                           'Sugerido por PREVERIX',
                           'Pendiente o en conflicto',
                           'Validado por el usuario') NOT NULL,          -- INV-5
  vigencia            ENUM('Vigente con evidencia',
                           'Vigencia pendiente',
                           'Histórico') NOT NULL,                        -- INV-5
  validacion_usuario  ENUM('sin_validar','validado') NOT NULL DEFAULT 'sin_validar',
  es_inferencia       TINYINT(1) NOT NULL DEFAULT 0,                   -- E14 · VR-3
  version             INT NOT NULL DEFAULT 1,                          -- INV-6
  version_anterior_id INT NULL,                                        -- INV-6
  es_historico        TINYINT(1) NOT NULL DEFAULT 0,                   -- INV-6
  extraccion_id       INT NULL,                                        -- E14
  creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_af_fuente FOREIGN KEY (fuente_id) REFERENCES fuentes(id) ON DELETE RESTRICT,  -- INV-1
  CONSTRAINT fk_af_prev   FOREIGN KEY (version_anterior_id) REFERENCES afirmaciones(id),      -- INV-6
  CONSTRAINT fk_af_extraccion FOREIGN KEY (extraccion_id) REFERENCES extracciones(id),
  CONSTRAINT uq_af_version UNIQUE (codigo, version),
  CONSTRAINT uq_af_prev    UNIQUE (version_anterior_id),     -- una versión solo tiene una sucesora
  CONSTRAINT chk_af_version CHECK (                           -- INV-6
    (version = 1 AND version_anterior_id IS NULL) OR (version > 1 AND version_anterior_id IS NOT NULL)),
  CONSTRAINT chk_af_historico CHECK (es_historico = 0 OR vigencia = 'Histórico'),
  CONSTRAINT chk_af_textos CHECK (CHAR_LENGTH(TRIM(valor)) > 0 AND CHAR_LENGTH(TRIM(atributo)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 8b. DESCARTES (Día 4 · E13 · VR-8): afirmaciones rechazadas con su regla
-- ---------------------------------------------------------------------
CREATE TABLE descartes (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  extraccion_id    INT NOT NULL,
  fuente_id        INT NOT NULL,
  regla            VARCHAR(20)  NOT NULL,
  motivo           VARCHAR(500) NOT NULL,
  afirmacion_json  TEXT NULL,
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_desc_ext    FOREIGN KEY (extraccion_id) REFERENCES extracciones(id),
  CONSTRAINT fk_desc_fuente FOREIGN KEY (fuente_id)     REFERENCES fuentes(id),
  CONSTRAINT chk_desc_regla CHECK (regla IN ('VR-1','VR-2','VR-3','VR-4','VR-5','VR-6','VR-7','REGLA-DATOS'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 9. ACCIONES  (hitos del plan R01)
-- ---------------------------------------------------------------------
CREATE TABLE acciones (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  paso          TINYINT NOT NULL,
  hito          VARCHAR(50)  NOT NULL,
  descripcion   VARCHAR(300) NOT NULL,
  cargo_id      INT NULL,
  afirmacion_id INT NOT NULL,
  canal         VARCHAR(200) NOT NULL,
  pertinencia   ENUM('alta','media','baja') NOT NULL,
  confianza     ENUM('alta','media','baja') NOT NULL,
  responsable   VARCHAR(150) NOT NULL,
  fecha         DATE NOT NULL,
  estado        ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido')
                NOT NULL DEFAULT 'pendiente',
  CONSTRAINT fk_acc_exp   FOREIGN KEY (expediente_id) REFERENCES expedientes(id),
  CONSTRAINT fk_acc_cargo FOREIGN KEY (cargo_id)      REFERENCES cargos(id),
  CONSTRAINT fk_acc_af    FOREIGN KEY (afirmacion_id) REFERENCES afirmaciones(id),
  CONSTRAINT chk_acc_paso CHECK (paso BETWEEN 1 AND 6),
  CONSTRAINT uq_acc_paso UNIQUE (expediente_id, paso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 10. DÍA 5 · Agentes y orquestación (E22–E25)
-- ---------------------------------------------------------------------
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

-- =====================================================================
-- TRIGGERS
-- =====================================================================
DELIMITER $$

-- INV-6 + INV-8 + regla 3.3: validación al insertar una afirmación
CREATE TRIGGER trg_af_before_insert BEFORE INSERT ON afirmaciones
FOR EACH ROW
BEGIN
  DECLARE v_fuente_sim TINYINT DEFAULT NULL;
  DECLARE v_sujeto_sim TINYINT DEFAULT NULL;
  DECLARE v_prev_version INT DEFAULT NULL;
  DECLARE v_prev_codigo VARCHAR(30) DEFAULT NULL;
  DECLARE v_prev_hist TINYINT DEFAULT NULL;
  DECLARE v_prev_tipo VARCHAR(20) DEFAULT NULL;
  DECLARE v_prev_sujeto INT DEFAULT NULL;
  DECLARE v_prev_atrib VARCHAR(100) DEFAULT NULL;

  -- INV-1: si fuente_id es NULL lo rechaza NOT NULL; si no existe, la FK.
  SELECT es_simulada INTO v_fuente_sim FROM fuentes WHERE id = NEW.fuente_id;

  -- El sujeto debe existir y saber si es simulado
  IF NEW.sujeto_tipo = 'organizacion' THEN
    SELECT 0 INTO v_sujeto_sim FROM organizaciones WHERE id = NEW.sujeto_id;
  ELSEIF NEW.sujeto_tipo = 'cargo' THEN
    SELECT es_simulado INTO v_sujeto_sim FROM cargos WHERE id = NEW.sujeto_id;
  ELSEIF NEW.sujeto_tipo = 'persona' THEN
    SELECT es_simulada INTO v_sujeto_sim FROM personas WHERE id = NEW.sujeto_id;
  ELSEIF NEW.sujeto_tipo = 'vinculo' THEN
    SELECT 1 INTO v_sujeto_sim FROM vinculos WHERE id = NEW.sujeto_id;
  END IF;
  IF v_sujeto_sim IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El sujeto de la afirmación no existe';
  END IF;

  -- Regla 3.3: un dato simulado nunca se atribuye a una fuente real
  IF v_sujeto_sim = 1 AND v_fuente_sim = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: una afirmación sobre un registro simulado debe apuntar a una fuente simulada (DEMO-)';
  END IF;
  -- INV-8: afirmación sustentada en fuente simulada lleva código DEMO-
  IF v_fuente_sim = 1 AND NEW.codigo NOT LIKE 'DEMO-%' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: una afirmación con fuente simulada debe tener código DEMO-';
  END IF;
  IF v_fuente_sim = 0 AND NEW.codigo LIKE 'DEMO-%' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-8: el prefijo DEMO- se reserva a datos simulados';
  END IF;

  -- INV-6: una versión nueva continúa exactamente a la anterior vigente
  IF NEW.version_anterior_id IS NOT NULL THEN
    SELECT version, codigo, es_historico, sujeto_tipo, sujeto_id, atributo
      INTO v_prev_version, v_prev_codigo, v_prev_hist, v_prev_tipo, v_prev_sujeto, v_prev_atrib
      FROM afirmaciones WHERE id = NEW.version_anterior_id;
    IF v_prev_hist = 1 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: solo se corrige la versión vigente, no una histórica';
    END IF;
    IF NEW.version <> v_prev_version + 1 OR NEW.codigo <> v_prev_codigo
       OR NEW.sujeto_tipo <> v_prev_tipo OR NEW.sujeto_id <> v_prev_sujeto
       OR NEW.atributo <> v_prev_atrib THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: la nueva versión debe conservar código, sujeto y atributo y numerarse como anterior + 1';
    END IF;
  END IF;
END$$

-- INV-6: nunca se sobrescribe el contenido de una afirmación
CREATE TRIGGER trg_af_before_update BEFORE UPDATE ON afirmaciones
FOR EACH ROW
BEGIN
  IF NOT (NEW.valor <=> OLD.valor) OR NOT (NEW.atributo <=> OLD.atributo)
     OR NOT (NEW.texto_literal <=> OLD.texto_literal) OR NOT (NEW.fuente_id <=> OLD.fuente_id)
     OR NOT (NEW.sujeto_tipo <=> OLD.sujeto_tipo) OR NOT (NEW.sujeto_id <=> OLD.sujeto_id)
     OR NOT (NEW.sujeto_texto <=> OLD.sujeto_texto) OR NOT (NEW.idioma <=> OLD.idioma)
     OR NOT (NEW.traduccion_es <=> OLD.traduccion_es) OR NOT (NEW.es_inferencia <=> OLD.es_inferencia)
     OR NOT (NEW.extraccion_id <=> OLD.extraccion_id)
     OR NOT (NEW.codigo <=> OLD.codigo) OR NOT (NEW.version <=> OLD.version)
     OR NOT (NEW.version_anterior_id <=> OLD.version_anterior_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: una afirmación no se actualiza; inserte una versión nueva';
  END IF;
  IF OLD.es_historico = 1 AND NEW.es_historico = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: una versión histórica no vuelve a ser vigente';
  END IF;
END$$

-- INV-6: el historial no se borra
CREATE TRIGGER trg_af_before_delete BEFORE DELETE ON afirmaciones
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: las afirmaciones no se borran';
END$$

-- Regla 3 del motor: una celda sin resultados no se elimina
CREATE TRIGGER trg_celda_before_delete BEFORE DELETE ON celdas_matriz
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regla 3: una celda de la matriz no se borra';
END$$

DELIMITER ;

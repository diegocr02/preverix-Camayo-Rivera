-- =====================================================================
-- PREVERIX PMV · database/despliegue.sql · Día 6 (generado a partir de schema.sql + seed.sql)
-- Para el hosting: la base ya existe con el nombre que da el panel; este archivo no borra ni crea
-- bases y no fija el nombre. En phpMyAdmin del hosting: elige tu base → Importar.
-- Datos: los DEMO del Día 3 (organización y 3 fuentes oficiales reales; todo lo demás simulado).
-- No contiene usuarios, claves ni datos personales reales.
-- =====================================================================
SET NAMES utf8mb4;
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

-- =====================================================================
-- PREVERIX PMV · database/seed.sql · Día 3
-- Regla de datos (Documento 3, §3.3):
--   * Lo REAL se limita a la organización y a sus 3 fuentes oficiales.
--   * Todo cargo, persona, vínculo o fuente que no proviene de una fuente
--     oficial real lleva código DEMO- y se muestra como «Simulado».
--   * Las afirmaciones sobre registros simulados apuntan a fuentes simuladas.
--   * Ninguna persona real entra a la base. No hay correos ni teléfonos.
-- Ejecutar después de schema.sql.
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Organización (1) · REAL · tomada de www.lasbambas.com (consulta 2026-12-06)
-- ---------------------------------------------------------------------
INSERT INTO organizaciones (id, razon_social, nombre_comercial, alias_es, alias_en, dominio_oficial) VALUES
(1, 'Minera Las Bambas', 'Las Bambas', 'Las Bambas', 'Las Bambas', 'lasbambas.com');

-- ---------------------------------------------------------------------
-- Expediente (1) · ficha del caso (sección B del D0)
-- ---------------------------------------------------------------------
INSERT INTO expedientes (id, organizacion_id, cliente, pais, sector, oferta, relacion_actual, area_interes,
  objetivo, ruta, idiomas, decision_profundidad, decision_modo, decision_reporte) VALUES
(1, 1, 'Minera Las Bambas (corporativo y operaciones)', 'Perú', 'Minería',
 'FRP / PRFV: rejillas, plataformas y tuberías', 'Nunca le ha vendido',
 'Logística, compras, abastecimiento, contratos, materiales y almacenes',
 'R00 «Conocer la organización» y luego R01 «Conseguir mi primera cotización» (RFQ por vía oficial)',
 'R00 -> R01', 'es,en', 'ampliada_criticas', 'desde_cero', 'html_imprimible');

-- ---------------------------------------------------------------------
-- Celdas de matriz (9) · sección F del D0
-- ---------------------------------------------------------------------
INSERT INTO celdas_matriz (id, expediente_id, familia, nivel, codigo_critico, aplicabilidad, motivo_no_aplica, prioridad, profundidad, estado_investigacion, fecha_ultima_consulta) VALUES
(1, 1, 'compras_bienes',    'gerencia',    NULL, 'aplica',    NULL, 'media', 'estandar', 'en_investigacion', '2026-12-06'),
(2, 1, 'compras_bienes',    'jefatura',    'C1', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(3, 1, 'compras_bienes',    'profesional', 'C2', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(4, 1, 'procura_proyectos', 'gerencia',    NULL, 'aplica',    NULL, 'baja',  'estandar', 'en_investigacion', '2026-12-06'),
(5, 1, 'procura_proyectos', 'jefatura',    NULL, 'aplica',    NULL, 'media', 'estandar', 'en_investigacion', '2026-12-06'),
(6, 1, 'procura_proyectos', 'profesional', NULL, 'aplica',    NULL, 'media', 'estandar', 'sin_resultados',   '2026-12-06'),
(7, 1, 'usuario_tecnico',   'gerencia',    NULL, 'no_aplica', 'No especifica material: decide la jefatura de mantenimiento', NULL, 'estandar', 'sin_investigar', NULL),
(8, 1, 'usuario_tecnico',   'jefatura',    'C3', 'aplica',    NULL, 'alta',  'ampliada', 'con_evidencia',    '2026-12-06'),
(9, 1, 'usuario_tecnico',   'profesional', NULL, 'aplica',    NULL, 'baja',  'estandar', 'en_investigacion', '2026-12-06');
-- E21 (Día 5): consultas previstas de D0 para las celdas críticas
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" jefe de abastecimiento',
                         consulta_en = '"Las Bambas" supply head'                      WHERE codigo_critico = 'C1';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" comprador materiales',
                         consulta_en = '"Las Bambas" materials buyer'                  WHERE codigo_critico = 'C2';
UPDATE celdas_matriz SET consulta_es = '"Las Bambas" superintendente mantenimiento planta',
                         consulta_en = '"Las Bambas" plant maintenance superintendent' WHERE codigo_critico = 'C3';

-- ---------------------------------------------------------------------
-- Fuentes (6) · 3 oficiales REALES + 3 SIMULADAS (DEMO-)
-- Las páginas oficiales no muestran fecha del dato -> fecha_dato NULL (D0, ambigüedad 2)
-- ---------------------------------------------------------------------
INSERT INTO fuentes (id, codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, autor, seccion, idioma, fecha_consulta, fecha_dato) VALUES
(1, 'FU-001', 0, 'oficial_cliente', 'Conociendo a Las Bambas', 'https://www.lasbambas.com/seccion-acerca-de-las-bambas-conociendo-a-las-bambas', 'lasbambas.com', 'Las Bambas', 'Acerca de', 'es', '2026-12-06', NULL),
(2, 'FU-002', 0, 'oficial_cliente', 'Registro para Proveedores', 'https://www.lasbambas.com/proveedores-registro-de-proveedores', 'lasbambas.com', 'Las Bambas', 'Proveedores', 'es', '2026-12-06', NULL),
(3, 'FU-003', 0, 'oficial_cliente', 'Sobre MMG', 'https://www.lasbambas.com/seccion-acerca-de-las-bambas-sobre-mmg', 'lasbambas.com', 'Las Bambas', 'Acerca de', 'es', '2026-12-06', NULL),
(4, 'DEMO-F-001', 1, 'oficial_cliente', 'Organigrama simulado del área de Supply Chain (representa una publicación oficial del cliente)', 'https://demo-organigrama.example/las-bambas/supply-chain', 'demo-organigrama.example', 'Simulado para el reto', 'Organigrama', 'es', '2026-12-06', '2026-10-01'),
(5, 'DEMO-F-002', 1, 'tercero', 'Nota de prensa sectorial simulada (tercero)', 'https://demo-noticias.example/mineria/abastecimiento-sur', 'demo-noticias.example', 'Simulado para el reto', 'Noticias', 'es', '2026-12-06', '2025-06-15'),
(6, 'DEMO-F-003', 1, 'declaracion_profesional', 'Perfiles profesionales simulados (declaraciones propias)', 'https://demo-perfiles.example/perfiles', 'demo-perfiles.example', 'Simulado para el reto', 'Perfil', 'es', '2026-12-06', '2026-09-20');

-- Fuentes de prueba del Día 4 (Documento 4, §6) · simuladas
INSERT INTO fuentes (id, codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, autor, seccion, idioma, fecha_consulta, fecha_dato) VALUES
(7, 'DEMO-F-A', 1, 'oficial_cliente',         'Texto A · Comunicado simulado de la nueva organización de Cadena de Suministro', 'Documento 4, §6 · Texto A (simulado)', 'demo-comunicados.example', 'Simulado para el reto', 'Comunicado', 'es', '2026-12-07', '2026-08-12'),
(8, 'DEMO-F-B', 1, 'declaracion_profesional', 'Texto B · Perfil profesional simulado',                                    'Documento 4, §6 · Texto B (simulado)', 'demo-perfiles.example',    'Simulado para el reto', 'Perfil',     'es', '2026-12-07', NULL),
(9, 'DEMO-F-C', 1, 'tercero',                 'Texto C · Aviso simulado de portal de empleo',                             'Documento 4, §6 · Texto C (simulado)', 'demo-empleos.example',     'Simulado para el reto', 'Empleo',     'es', '2026-12-07', '2026-11-03');

-- ---------------------------------------------------------------------
-- Cargos (10) · SIMULADOS (DEMO-): las páginas oficiales consultadas no
-- publican títulos de cargos de compras, logística ni mantenimiento.
-- 3 familias × 3 niveles; 2 con título original en inglés; 4 sin titular.
-- ---------------------------------------------------------------------
INSERT INTO cargos (id, codigo, es_simulado, organizacion_id, celda_id, titulo_original, idioma_titulo, titulo_traduccion, familia_principal, familia_secundaria, nivel) VALUES
(1,  'DEMO-C-01', 1, 1, 1, 'Gerente de Cadena de Suministro',          'es', NULL, 'compras_bienes',    NULL, 'gerencia'),
(2,  'DEMO-C-02', 1, 1, 2, 'Superintendente de Abastecimiento',        'es', NULL, 'compras_bienes',    NULL, 'jefatura'),
(3,  'DEMO-C-03', 1, 1, 2, 'Warehouse & Logistics Superintendent',     'en', 'Superintendente de Almacenes y Logística', 'compras_bienes', NULL, 'jefatura'),
(4,  'DEMO-C-04', 1, 1, 3, 'Comprador de Materiales',                  'es', NULL, 'compras_bienes',    NULL, 'profesional'),
(5,  'DEMO-C-05', 1, 1, 3, 'Senior Materials Buyer',                   'en', 'Comprador sénior de materiales', 'compras_bienes', NULL, 'profesional'),
(6,  'DEMO-C-06', 1, 1, 4, 'Gerente de Proyectos de Capital',          'es', NULL, 'procura_proyectos', NULL, 'gerencia'),
(7,  'DEMO-C-07', 1, 1, 5, 'Jefe de Contratos de Proyectos',           'es', NULL, 'procura_proyectos', 'compras_bienes', 'jefatura'),
(8,  'DEMO-C-08', 1, 1, 6, 'Especialista de Procura',                  'es', NULL, 'procura_proyectos', NULL, 'profesional'),
(9,  'DEMO-C-09', 1, 1, 8, 'Superintendente de Mantenimiento Planta',  'es', NULL, 'usuario_tecnico',   NULL, 'jefatura'),
(10, 'DEMO-C-10', 1, 1, 9, 'Planificador de Mantenimiento',            'es', NULL, 'usuario_tecnico',   NULL, 'profesional');

-- ---------------------------------------------------------------------
-- Personas (8) · todas SIMULADAS, nombres evidentemente ficticios
-- ---------------------------------------------------------------------
INSERT INTO personas (id, codigo, nombre_mostrado, es_simulada) VALUES
(1, 'DEMO-P-001', 'Alfa Ficticio Demo',    1),
(2, 'DEMO-P-002', 'Beta Ficticia Demo',    1),
(3, 'DEMO-P-003', 'Gamma Ficticio Demo',   1),
(4, 'DEMO-P-004', 'Delta Ficticia Demo',   1),
(5, 'DEMO-P-005', 'Épsilon Ficticio Demo', 1),
(6, 'DEMO-P-006', 'Zeta Ficticia Demo',    1),
(7, 'DEMO-P-007', 'Eta Ficticio Demo',     1),
(8, 'DEMO-P-008', 'Theta Ficticia Demo',   1);

-- ---------------------------------------------------------------------
-- Vínculos (8) · 6 con cargo, 2 con cargo NULL (personas sin cargo conocido)
-- Cargos sin titular: DEMO-C-06, DEMO-C-07, DEMO-C-08, DEMO-C-10
-- ---------------------------------------------------------------------
INSERT INTO vinculos (id, codigo, persona_id, organizacion_id, cargo_id, fecha_inicio, fecha_fin) VALUES
(1, 'DEMO-V-001', 1, 1, 1,    '2022-03-01', NULL),
(2, 'DEMO-V-002', 2, 1, 2,    '2021-08-15', NULL),
(3, 'DEMO-V-003', 3, 1, 3,    NULL,         NULL),
(4, 'DEMO-V-004', 4, 1, 4,    '2023-01-10', NULL),
(5, 'DEMO-V-005', 5, 1, 5,    NULL,         NULL),
(6, 'DEMO-V-006', 6, 1, 9,    '2020-05-04', NULL),
(7, 'DEMO-V-007', 7, 1, NULL, NULL,         NULL),
(8, 'DEMO-V-008', 8, 1, NULL, NULL,         NULL);

-- ---------------------------------------------------------------------
-- Afirmaciones (25 vigentes + 1 versión histórica)
-- 7 estados de evidencia y 3 de vigencia cubiertos.
-- AF-0001..AF-0006: sobre la organización, con fuente oficial REAL.
-- DEMO-AF-*: sobre registros simulados, con fuente simulada.
-- ---------------------------------------------------------------------
INSERT INTO afirmaciones (id, codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, validacion_usuario) VALUES
-- Organización (REAL)
(1,  'AF-0001', 1, 'organizacion', 1, 'ubicacion',
     'Distritos de Challhuahuacho, Tambobamba y Coyllurqui (prov. Cotabambas) y Progreso (prov. Grau), región Apurímac',
     'se ubica entre los distritos de Challhuahuacho, Tambobamba y Coyllurqui, provincia de Cotabambas',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(2,  'AF-0002', 2, 'organizacion', 1, 'canal_proveedores',
     'Formulario «Registro para Proveedores» en lasbambas.com, con proceso de homologación',
     'llevamos a cabo procesos de homologación de nuestros proveedores',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(3,  'AF-0003', 3, 'organizacion', 1, 'operador',
     'MMG, productor de metales base con sede en Melbourne; accionista mayoritario China Minmetals Corporation',
     'Con sede en Melbourne, Australia, MMG es un productor global de metales base de mediana escala',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(4,  'AF-0004', 1, 'organizacion', 1, 'yacimientos',
     'Ferrobamba, Chalcobamba y Sulfobamba',
     'Ferrobamba, Chalcobamba y Sulfobamba',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(5,  'AF-0005', 2, 'organizacion', 1, 'requisito_registro',
     'El registro de proveedor exige una casilla electrónica genérica, no personal',
     'debe incluir una casilla electrónica genérica y no personal',
     'Confirmado por el cliente', 'Vigencia pendiente', 'sin_validar'),
(6,  'AF-0006', 2, 'organizacion', 1, 'acceso_registro',
     'Pendiente: el formulario pide el RUC del proveedor; el equipo lo revisó y lo atestigua',
     'Razón Social (*) ... RUC',
     'Validado por el usuario', 'Vigencia pendiente', 'validado'),
-- Cargos (SIMULADOS)
(7,  'DEMO-AF-0007', 4, 'cargo', 2, 'funcion',
     'Gestiona el abastecimiento de bienes y materiales de operación',
     'La Superintendencia de Abastecimiento gestiona bienes y materiales de operación',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(8,  'DEMO-AF-0008', 4, 'cargo', 2, 'participa_homologacion',
     'Probablemente participa en la homologación de proveedores nuevos',
     'Inferencia a partir del organigrama simulado',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
(9,  'DEMO-AF-0009', 4, 'cargo', 3, 'funcion',
     'Supervisa almacenes y logística de entrada de materiales al sitio',
     'Warehouse & Logistics Superintendent: inbound materials and site warehouses',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(10, 'DEMO-AF-0010', 5, 'cargo', 4, 'categoria_que_compra',
     'Materiales de mantenimiento: rejillas y estructuras metálicas',
     'el comprador de materiales atiende rejillas y estructuras',
     'Reportado por tercero', 'Vigente con evidencia', 'sin_validar'),
(11, 'DEMO-AF-0011', 5, 'cargo', 4, 'interes_frp',
     'Podría evaluar rejillas de FRP como alternativa a las metálicas',
     'Inferencia a partir de la nota sectorial simulada',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
(12, 'DEMO-AF-0012', 4, 'cargo', 5, 'funcion',
     'Compra materiales a granel para el mantenimiento de planta',
     'Senior Materials Buyer: bulk materials for plant maintenance',
     'Corroborado por fuentes independientes', 'Vigente con evidencia', 'sin_validar'),
(13, 'DEMO-AF-0013', 4, 'cargo', 9, 'funcion',
     'Define especificaciones de plataformas en planta',
     'El Superintendente de Mantenimiento Planta define especificaciones de plataformas',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(14, 'DEMO-AF-0014', 5, 'cargo', 1, 'reporta_a',
     'Reportaba a la Vicepresidencia de Operaciones (estructura anterior)',
     'la gerencia de cadena de suministro reportaba a operaciones',
     'Reportado por tercero', 'Histórico', 'sin_validar'),
(15, 'DEMO-AF-0015', 4, 'cargo', 7, 'funcion',
     'Administra contratos de proyectos de capital (otra fuente lo ubica en compras)',
     'Jefe de Contratos de Proyectos',
     'Pendiente o en conflicto', 'Vigencia pendiente', 'sin_validar'),
(16, 'DEMO-AF-0016', 5, 'cargo', 6, 'existe_en_estructura',
     'Existe una Gerencia de Proyectos de Capital',
     'la gerencia de proyectos de capital de la minera',
     'Reportado por tercero', 'Vigencia pendiente', 'sin_validar'),
(17, 'DEMO-AF-0017', 4, 'cargo', 10, 'funcion',
     'Planifica paradas de planta y repuestos',
     'Planificador de Mantenimiento: paradas de planta y repuestos',
     'Confirmado por el cliente', 'Vigente con evidencia', 'sin_validar'),
(18, 'DEMO-AF-0018', 4, 'cargo', 8, 'funcion',
     'Probablemente gestiona la procura de equipos para proyectos',
     'Inferencia a partir del organigrama simulado',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar'),
-- Personas (SIMULADAS)
(19, 'DEMO-AF-0019', 6, 'persona', 1, 'area',
     'Cadena de suministro', 'Trabajo en cadena de suministro',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(20, 'DEMO-AF-0020', 6, 'persona', 2, 'experiencia',
     '8 años en abastecimiento minero', 'Ocho años en abastecimiento minero',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(21, 'DEMO-AF-0021', 6, 'persona', 3, 'idioma',
     'Inglés avanzado', 'Inglés avanzado',
     'Declarado por el profesional', 'Vigente con evidencia', 'sin_validar'),
(22, 'DEMO-AF-0022', 5, 'persona', 4, 'area',
     'Compras de materiales', 'responsable de compras de materiales',
     'Corroborado por fuentes independientes', 'Vigente con evidencia', 'sin_validar'),
(23, 'DEMO-AF-0023', 5, 'persona', 5, 'area',
     'Contratos (otra fuente lo ubica en compras)', 'del área de contratos',
     'Pendiente o en conflicto', 'Vigencia pendiente', 'sin_validar'),
(24, 'DEMO-AF-0024', 6, 'persona', 7, 'area',
     'Mantenimiento', 'Área de mantenimiento',
     'Validado por el usuario', 'Vigencia pendiente', 'validado'),
(25, 'DEMO-AF-0025', 5, 'persona', 8, 'interes',
     'Probablemente vinculada a proyectos de capital', 'Inferencia a partir de la nota sectorial simulada',
     'Sugerido por PREVERIX', 'Vigencia pendiente', 'sin_validar');

-- Afirmación con dos versiones (INV-6): se inserta la versión 2 y la 1 pasa a histórico.
INSERT INTO afirmaciones (id, codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal, estado_evidencia, vigencia, version, version_anterior_id) VALUES
(26, 'DEMO-AF-0013', 4, 'cargo', 9, 'funcion',
     'Define especificaciones técnicas de rejillas y plataformas en planta',
     'El Superintendente de Mantenimiento Planta define especificaciones técnicas de rejillas y plataformas',
     'Confirmado por el cliente', 'Vigente con evidencia', 2, 13);
UPDATE afirmaciones SET es_historico = 1, vigencia = 'Histórico' WHERE id = 13;

-- ---------------------------------------------------------------------
-- Acciones (6) · hitos del plan R01, todos «pendiente»
-- ---------------------------------------------------------------------
INSERT INTO acciones (expediente_id, paso, hito, descripcion, cargo_id, afirmacion_id, canal, pertinencia, confianza, responsable, fecha, estado) VALUES
(1, 1, 'registro',     'Completar el «Registro para Proveedores» en lasbambas.com',               NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'alta',  'alta',  'Persona de ventas del proveedor', '2026-12-10', 'pendiente'),
(1, 2, 'categoria',    'Declarar el giro y el producto FRP/PRFV (rejillas, plataformas, tuberías)', NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'alta',  'media', 'Persona de ventas del proveedor', '2026-12-10', 'pendiente'),
(1, 3, 'interlocutor', 'Identificar al representante de contratación por la vía formal',          NULL, 2, 'Página de Proveedores (lasbambas.com)',     'alta',  'baja',  'Persona de ventas del proveedor', '2026-12-17', 'pendiente'),
(1, 4, 'presentacion', 'Presentar la línea FRP por el canal formal de proveedores',               NULL, 2, 'Registro para Proveedores (lasbambas.com)', 'media', 'baja',  'Persona de ventas del proveedor', '2027-01-08', 'pendiente'),
(1, 5, 'evaluacion',   'Atender el proceso de homologación del proveedor',                        NULL, 2, 'Homologación de proveedores',               'alta',  'media', 'Persona de ventas del proveedor', '2027-01-22', 'pendiente'),
(1, 6, 'solicitud_cotizacion', 'Recibir la primera solicitud de cotización (RFQ) por la vía formal', NULL, 2, 'Vía formal de Las Bambas',               'alta',  'baja',  'Persona de ventas del proveedor', '2027-02-15', 'pendiente');

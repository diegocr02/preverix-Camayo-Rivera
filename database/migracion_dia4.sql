-- =====================================================================
-- PREVERIX PMV · database/migracion_dia4.sql · Día 4 · Motor de IA
-- Aplica sobre la base del Día 3 SIN borrar datos.
-- (Una instalación nueva no la necesita: schema.sql y seed.sql ya la incluyen.)
-- Enmiendas a design.md: E11–E15 (ver docs/bitacora-dia4.md).
-- =====================================================================
USE preverix;
SET NAMES utf8mb4;

-- E11 · Tipo de fuente (lo usa VR-4 para asignar el estado de evidencia)
ALTER TABLE fuentes
  ADD COLUMN tipo_fuente ENUM('oficial_cliente','declaracion_profesional','tercero')
      NOT NULL DEFAULT 'tercero' AFTER es_simulada;
UPDATE fuentes SET tipo_fuente = 'oficial_cliente'         WHERE codigo IN ('FU-001','FU-002','FU-003','DEMO-F-001');
UPDATE fuentes SET tipo_fuente = 'tercero'                 WHERE codigo = 'DEMO-F-002';
UPDATE fuentes SET tipo_fuente = 'declaracion_profesional' WHERE codigo = 'DEMO-F-003';
ALTER TABLE fuentes MODIFY tipo_fuente ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL;

-- E12 · Registro de cada ejecución del extractor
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

-- E13 · Registro de descartes (VR-8): toda afirmación rechazada, con la regla que la rechazó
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

-- E14 · Afirmaciones: texto del sujeto, idioma y traducción (INV-2 también para títulos de personas),
--       marca de inferencia y extracción de origen
ALTER TABLE afirmaciones
  ADD COLUMN sujeto_texto  VARCHAR(255) NULL AFTER sujeto_id,
  ADD COLUMN idioma        ENUM('es','en') NULL AFTER texto_literal,
  ADD COLUMN traduccion_es VARCHAR(255) NULL AFTER idioma,
  ADD COLUMN es_inferencia TINYINT(1) NOT NULL DEFAULT 0 AFTER validacion_usuario,
  ADD COLUMN extraccion_id INT NULL AFTER es_historico,
  ADD CONSTRAINT fk_af_extraccion FOREIGN KEY (extraccion_id) REFERENCES extracciones(id);

-- E15 · INV-6 también protege los campos nuevos
DROP TRIGGER IF EXISTS trg_af_before_update;
DELIMITER $$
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
DELIMITER ;

-- Fuentes de prueba del Día 4 (Documento 4, §6). Simuladas: no contienen datos reales.
INSERT INTO fuentes (codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, autor, seccion, idioma, fecha_consulta, fecha_dato) VALUES
('DEMO-F-A', 1, 'oficial_cliente',         'Texto A · Comunicado simulado de la nueva organización de Cadena de Suministro', 'Documento 4, §6 · Texto A (simulado)', 'demo-comunicados.example', 'Simulado para el reto', 'Comunicado', 'es', '2026-12-07', '2026-08-12'),
('DEMO-F-B', 1, 'declaracion_profesional', 'Texto B · Perfil profesional simulado',                                    'Documento 4, §6 · Texto B (simulado)', 'demo-perfiles.example',    'Simulado para el reto', 'Perfil',     'es', '2026-12-07', NULL),
('DEMO-F-C', 1, 'tercero',                 'Texto C · Aviso simulado de portal de empleo',                             'Documento 4, §6 · Texto C (simulado)', 'demo-empleos.example',     'Simulado para el reto', 'Empleo',     'es', '2026-12-07', '2026-11-03');

-- =====================================================================
-- PREVERIX · database/reiniciar_dia5.sql
-- Deja la base lista para grabar las pruebas A1–A5 del Día 5 desde cero.
-- Conserva TODO lo del Día 3 (seed y las correcciones hechas hasta la afirmación id 28).
-- Borra:
--   · lo del Día 5: planes R01, sus acciones, informes de n8n y conversaciones con el agente;
--   · lo que creó el extractor del Día 4 (igual que reiniciar_dia4.sql);
--   · las afirmaciones registradas a mano después del Día 3 (id > 28), como la de la prueba A2.
-- Con la base así, el auditor muestra los cinco estados de celda (A1).
-- Herramienta de desarrollo: quita un momento el trigger que impide borrar afirmaciones (INV-6)
-- y lo vuelve a crear al final.
-- =====================================================================
USE preverix;
SET NAMES utf8mb4;

DROP TRIGGER IF EXISTS trg_af_before_delete;

-- Día 5
DELETE FROM agente_mensajes;
DELETE FROM plan_acciones;
DELETE FROM planes_r01;
DELETE FROM informes;

-- Afirmaciones manuales posteriores al Día 3 (las versiones nuevas primero: apuntan a la anterior)
DELETE FROM afirmaciones WHERE extraccion_id IS NULL AND id > 28 ORDER BY id DESC;

-- Día 4 (extractor)
DELETE FROM afirmaciones WHERE extraccion_id IS NOT NULL ORDER BY id DESC;
DELETE FROM descartes;
DELETE FROM extracciones;
DELETE FROM vinculos WHERE id > 8;
DELETE FROM personas WHERE id > 8 AND NOT EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = personas.id);
DELETE FROM cargos   WHERE id > 10 AND NOT EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = cargos.id);

ALTER TABLE agente_mensajes AUTO_INCREMENT = 1;
ALTER TABLE plan_acciones AUTO_INCREMENT = 1;
ALTER TABLE planes_r01 AUTO_INCREMENT = 1;
ALTER TABLE informes AUTO_INCREMENT = 1;
ALTER TABLE extracciones AUTO_INCREMENT = 1;
ALTER TABLE descartes AUTO_INCREMENT = 1;

DELIMITER $$
CREATE TRIGGER trg_af_before_delete BEFORE DELETE ON afirmaciones
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: las afirmaciones no se borran';
END$$
DELIMITER ;

SELECT 'Base lista para grabar A1–A5' AS resultado,
       (SELECT COUNT(*) FROM afirmaciones) AS afirmaciones,
       (SELECT COUNT(*) FROM cargos) AS cargos,
       (SELECT COUNT(*) FROM planes_r01) AS planes,
       (SELECT COUNT(*) FROM informes) AS informes;

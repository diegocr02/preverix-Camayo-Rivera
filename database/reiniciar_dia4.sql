-- =====================================================================
-- PREVERIX · database/reiniciar_dia4.sql
-- Deja la base como antes de la primera extracción del Día 4, para repetir las pruebas E1–E4
-- (por ejemplo, antes de grabar el video). Conserva TODO lo del Día 3 (seed y tus correcciones).
-- Borra solo lo que creó el extractor: sus afirmaciones, descartes y extracciones, y los cargos,
-- personas y vínculos nuevos (los del seed son cargos 1–10, personas 1–8 y vínculos 1–8).
-- Es una herramienta de desarrollo: quita un momento el trigger que impide borrar afirmaciones
-- (INV-6) y lo vuelve a crear al final.
-- =====================================================================
USE preverix;
SET NAMES utf8mb4;

DROP TRIGGER IF EXISTS trg_af_before_delete;
DELETE FROM afirmaciones WHERE extraccion_id IS NOT NULL;
DELETE FROM descartes;
DELETE FROM extracciones;
DELETE FROM vinculos WHERE id > 8;
DELETE FROM personas WHERE id > 8 AND NOT EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = personas.id);
DELETE FROM cargos   WHERE id > 10 AND NOT EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = cargos.id);
ALTER TABLE extracciones AUTO_INCREMENT = 1;
ALTER TABLE descartes AUTO_INCREMENT = 1;

DELIMITER $$
CREATE TRIGGER trg_af_before_delete BEFORE DELETE ON afirmaciones
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'INV-6: las afirmaciones no se borran';
END$$
DELIMITER ;

SELECT 'Base lista para repetir E1–E4' AS resultado,
       (SELECT COUNT(*) FROM afirmaciones) AS afirmaciones,
       (SELECT COUNT(*) FROM cargos) AS cargos,
       (SELECT COUNT(*) FROM personas) AS personas;

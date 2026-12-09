-- =====================================================================
-- PREVERIX · Usuario de la base para la APLICACIÓN (Día 6, enmienda E35)
-- Mínimos permisos: SELECT, INSERT y UPDATE sobre la base preverix. Sin DELETE, sin DROP/ALTER, sin GRANT.
--   * INSERT: registrar fuentes, afirmaciones, extracciones, planes, acciones e informes.
--   * UPDATE: pasar una versión a «Histórico» (único UPDATE que permite el trigger), aceptar un plan,
--     cerrar una extracción y editar la ficha del expediente.
-- La aplicación no borra nada: los reinicios de prueba (reiniciar_dia*.sql) se ejecutan como administrador.
-- Antes de ejecutar, cambia CAMBIA_ESTA_CLAVE por una clave propia y pon la MISMA clave en app/config.php
-- (db_user = preverix_app). app/config.php no se sube al repositorio.
-- En el hosting se crea el usuario desde su panel con los mismos permisos.
-- =====================================================================
DROP USER IF EXISTS 'preverix_app'@'localhost';
DROP USER IF EXISTS 'preverix_app'@'127.0.0.1';
CREATE USER 'preverix_app'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
CREATE USER 'preverix_app'@'127.0.0.1' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
GRANT SELECT, INSERT, UPDATE ON preverix.* TO 'preverix_app'@'localhost';
GRANT SELECT, INSERT, UPDATE ON preverix.* TO 'preverix_app'@'127.0.0.1';
FLUSH PRIVILEGES;
-- Comprobación: SHOW GRANTS FOR 'preverix_app'@'127.0.0.1';
--   debe mostrar solo USAGE y SELECT, INSERT, UPDATE ON `preverix`.*

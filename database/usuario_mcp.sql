-- =====================================================================
-- PREVERIX · Usuario de la base para el servidor MCP (Día 4)
-- Permiso de SELECT ÚNICAMENTE sobre la base preverix. No se usa root.
-- Antes de ejecutar, cambia CAMBIA_ESTA_CLAVE por una clave propia y pon
-- la MISMA clave en mcp/.env (MCP_DB_PASS). mcp/.env no se sube al repositorio.
-- =====================================================================
DROP USER IF EXISTS 'preverix_mcp'@'localhost';
DROP USER IF EXISTS 'preverix_mcp'@'127.0.0.1';
CREATE USER 'preverix_mcp'@'localhost' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
CREATE USER 'preverix_mcp'@'127.0.0.1' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'localhost';
GRANT SELECT ON preverix.* TO 'preverix_mcp'@'127.0.0.1';
FLUSH PRIVILEGES;
-- Comprobación: SHOW GRANTS FOR 'preverix_mcp'@'localhost';
--   debe mostrar solo USAGE y SELECT ON `preverix`.*

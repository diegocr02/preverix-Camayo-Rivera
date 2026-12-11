<?php
// Conexión PDO única. Todas las consultas usan sentencias preparadas.

// S6 (Día 6, enmienda E36): ningún error muestra rutas, consultas ni credenciales en pantalla.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $ex): void {
    error_log('PREVERIX · error no controlado: ' . $ex->getMessage() . ' en ' . $ex->getFile() . ':' . $ex->getLine());
    error_generico(500, 'Ocurrió un error inesperado. El detalle quedó en el registro del servidor.');
});

/** Respuesta de error sin detalles internos: HTML para las pantallas y JSON para app/api/. */
function error_generico(int $codigo, string $mensaje): void
{
    if (!headers_sent()) http_response_code($codigo);
    $esApi = str_contains(strtr($_SERVER['SCRIPT_FILENAME'] ?? '', '\\', '/'), '/api/');    if ($esApi || PHP_SAPI === 'cli') {
        if (!headers_sent() && PHP_SAPI !== 'cli') header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
    } else {
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>PREVERIX · Error</title>'
           . '<link rel="stylesheet" href="assets/css/estilo.css"></head><body><main style="max-width:40rem;margin:3rem auto">'
           . '<h1>PREVERIX</h1><p class="flash error">' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>'
           . '<p><a href="index.php">Volver al inicio</a></p></main></body></html>';
    }
    exit;
}
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $ruta = __DIR__ . '/../config.php';
    if (!is_file($ruta)) {
        http_response_code(500);
        exit('Falta app/config.php: copia app/config.example.php como app/config.php y completa tus credenciales.');
    }
    $c = require $ruta;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['db_host'], $c['db_port'], $c['db_name'], $c['db_charset']);
    try {
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        // S6 (Día 6): el detalle (con usuario y servidor) solo va al registro del servidor, nunca a la pantalla.
        error_log('PREVERIX · sin conexión a la base: ' . $ex->getMessage());
        error_generico(503, 'La base de datos no está disponible en este momento. Inténtalo de nuevo en unos minutos.');
    }
    return $pdo;
}

/** Ejecuta una consulta preparada y devuelve el statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

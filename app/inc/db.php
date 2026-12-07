<?php
// Conexión PDO única. Todas las consultas usan sentencias preparadas.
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
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

/** Ejecuta una consulta preparada y devuelve el statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

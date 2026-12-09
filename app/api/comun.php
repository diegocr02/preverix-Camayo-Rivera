<?php
// Utilidades de los endpoints que usa n8n.

/** Los endpoints solo atienden pedidos de esta misma máquina (n8n instalado localmente; ver bitacora-dia5.md). */
function solo_local(): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
        responder_json(['error' => 'Solo se aceptan pedidos locales.'], 403);
    }
}

function responder_json(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

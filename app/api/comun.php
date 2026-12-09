<?php
// Utilidades de los endpoints que usa n8n.

/** Los endpoints solo atienden pedidos de esta misma máquina (n8n instalado localmente; ver bitacora-dia5.md). */
function solo_local(): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    // Día 6 (E37): detrás de un túnel (ngrok) o un proxy el pedido llega desde 127.0.0.1, pero trae
    // cabeceras de reenvío: en ese caso viene de Internet y se rechaza igual.
    $reenviado = !empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !empty($_SERVER['HTTP_X_FORWARDED_HOST'])
              || !empty($_SERVER['HTTP_FORWARDED']) || !empty($_SERVER['HTTP_NGROK_SKIP_BROWSER_WARNING']);
    if (!in_array($ip, ['127.0.0.1', '::1'], true) || $reenviado) {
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

<?php
// POST app/api/informe.php · cuerpo JSON {"texto": "...", "vacios": 2, "origen": "n8n"}
// Guarda el resumen que redacta el flujo de n8n (nodo 5). El texto se guarda como DATO, nunca como instrucción:
// no se envía a ningún modelo, se muestra escapado en P6 y se rechaza si pasa de 1000 caracteres.
require_once __DIR__ . '/../inc/util.php';
require_once __DIR__ . '/comun.php';

solo_local();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_json(['error' => 'Usa POST con un cuerpo JSON {"texto": "..."}'], 405);
}
$cuerpo = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($cuerpo)) {
    responder_json(['error' => 'El cuerpo no es JSON.'], 400);
}
$texto = $cuerpo['texto'] ?? null;
if (!is_string($texto) || trim($texto) === '') {
    responder_json(['error' => 'Falta «texto».'], 400);
}
$texto = trim(str_replace("\r\n", "\n", $texto));
if (mb_strlen($texto) > 1000) {
    responder_json(['error' => 'El texto tiene ' . mb_strlen($texto) . ' caracteres; el máximo es 1000.'], 422);
}
$vacios = isset($cuerpo['vacios']) && is_numeric($cuerpo['vacios']) ? (int)$cuerpo['vacios'] : null;
$origen = is_string($cuerpo['origen'] ?? null) ? mb_substr(preg_replace('/[^\w\-]/u', '', $cuerpo['origen']), 0, 30) : 'n8n';

q('INSERT INTO informes (origen, texto, vacios) VALUES (?, ?, ?)', [$origen ?: 'n8n', $texto, $vacios]);
responder_json(['ok' => true, 'id' => (int)db()->lastInsertId(), 'caracteres' => mb_strlen($texto)], 201);

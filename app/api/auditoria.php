<?php
// GET app/api/auditoria.php → JSON del auditor (lo llama el nodo 2 del flujo de n8n y la herramienta MCP ver_vacios).
// Solo lee: usa el auditor en código (app/inc/auditor.php), sin IA.
require_once __DIR__ . '/../inc/auditor.php';
require_once __DIR__ . '/comun.php';

solo_local();
try {
    responder_json(auditar(db(), 1, false));
} catch (Throwable $ex) {
    responder_json(['error' => $ex->getMessage()], 500);
}

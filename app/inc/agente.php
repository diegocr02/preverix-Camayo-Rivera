<?php
// =====================================================================
// AGENTE ESTRATEGA R01 · Ruta A (Documento 5, §4): agente dentro de la aplicación con llamada a funciones de Gemini.
// El agente CONSULTA y PROPONE. No tiene ninguna herramienta que escriba: las cuatro herramientas ejecutan SELECT
// fijos con el usuario de base preverix_mcp (solo SELECT), el mismo del servidor MCP del Día 4.
// La conversación la guarda la APLICACIÓN (tabla agente_mensajes); el plan lo valida el código (inc/plan.php).
// =====================================================================
require_once __DIR__ . '/ia.php';          // env(), http_post_json()
require_once __DIR__ . '/auditor.php';

const AGENTE_MAX_RONDAS = 6;                // tope de llamadas al modelo por pregunta (presupuesto de la cuota gratuita)

/** Conexión de SOLO LECTURA (usuario preverix_mcp, credenciales en mcp/.env, fuera del repositorio). */
function db_lectura(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $ruta = dirname(__DIR__, 2) . '/mcp/.env';
    $c = [];
    if (is_file($ruta)) {
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            if ($l === '' || $l[0] === '#' || !str_contains($l, '=')) continue;
            [$k, $v] = explode('=', $l, 2);
            $c[trim($k)] = trim(trim($v), "\"'");
        }
    }
    if (empty($c['MCP_DB_PASS'])) {
        throw new RuntimeException('Falta mcp/.env con el usuario de solo lectura (ver mcp/README.md y database/usuario_mcp.sql).');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['MCP_DB_HOST'] ?? '127.0.0.1',
                   (int)($c['MCP_DB_PORT'] ?? 3306), $c['MCP_DB_NAME'] ?? 'preverix');
    $pdo = new PDO($dsn, $c['MCP_DB_USER'] ?? 'preverix_mcp', $c['MCP_DB_PASS'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

/** Solo SELECT, con parámetros (misma regla que _select() del servidor MCP). */
function sel(string $sql, array $p = []): array
{
    if (!preg_match('/^\s*SELECT\b/i', $sql)) throw new RuntimeException('El agente es de solo lectura.');
    $st = db_lectura()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

const ALIAS_FAMILIA = [
    'compras' => 'compras_bienes', 'compra' => 'compras_bienes', 'bienes' => 'compras_bienes', 'abastecimiento' => 'compras_bienes',
    'logistica' => 'compras_bienes', 'logística' => 'compras_bienes', 'almacenes' => 'compras_bienes', 'compras de bienes' => 'compras_bienes',
    'procura' => 'procura_proyectos', 'proyectos' => 'procura_proyectos', 'contratos' => 'procura_proyectos', 'contrato' => 'procura_proyectos',
    'procura de proyectos' => 'procura_proyectos', 'mantenimiento' => 'usuario_tecnico', 'usuario tecnico' => 'usuario_tecnico',
    'usuario técnico' => 'usuario_tecnico',
];
const ALIAS_NIVEL = ['gerente' => 'gerencia', 'jefe' => 'jefatura', 'superintendencia' => 'jefatura', 'superintendente' => 'jefatura',
                     'profesionales' => 'profesional'];

function normalizar_filtro(?string $v, array $catalogo, array $alias): ?string
{
    $v = mb_strtolower(trim((string)$v));
    if ($v === '' || in_array($v, ['todas', 'todos', 'cualquiera'], true)) return null;
    if (isset($catalogo[$v])) return $v;
    foreach ($catalogo as $k => $t) if ($v === mb_strtolower($t)) return $k;
    if (isset($alias[$v])) return $alias[$v];
    throw new InvalidArgumentException("Valor no reconocido: «{$v}». Usa uno de: " . implode(', ', array_keys($catalogo)) . '.');
}

// ---------------------------------------------------------------------
// Las cuatro herramientas (solo lectura)
// ---------------------------------------------------------------------
function tool_buscar_cargos(array $a): array
{
    $fam = normalizar_filtro($a['familia'] ?? null, FAMILIAS, ALIAS_FAMILIA);
    $niv = normalizar_filtro($a['nivel'] ?? null, NIVELES, ALIAS_NIVEL);
    $sinTit = !empty($a['solo_sin_titular']);
    $filas = sel("SELECT c.id, c.codigo, c.es_simulado, c.titulo_original, c.idioma_titulo, c.titulo_traduccion,
                         c.familia_principal, c.nivel,
                         (SELECT GROUP_CONCAT(CONCAT(p.codigo, ' ', p.nombre_mostrado) SEPARATOR '; ')
                            FROM vinculos v JOIN personas p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares
                    FROM cargos c
                   WHERE (? IS NULL OR c.familia_principal = ? OR c.familia_secundaria = ?)
                     AND (? IS NULL OR c.nivel = ?)
                     AND (? = 0 OR NOT EXISTS (SELECT 1 FROM vinculos v WHERE v.cargo_id = c.id))
                   ORDER BY c.familia_principal, FIELD(c.nivel,'gerencia','jefatura','profesional'), c.codigo",
                 [$fam, $fam, $fam, $niv, $niv, $sinTit ? 1 : 0]);
    $cargos = [];
    foreach ($filas as $f) {
        $afs = sel("SELECT codigo, atributo, estado_evidencia, vigencia FROM afirmaciones
                     WHERE sujeto_tipo = 'cargo' AND sujeto_id = ? AND es_historico = 0 ORDER BY id", [$f['id']]);
        $cargos[] = [
            'codigo' => $f['codigo'], 'simulado' => (bool)$f['es_simulado'],
            'titulo_original' => $f['titulo_original'], 'idioma_titulo' => $f['idioma_titulo'], 'traduccion' => $f['titulo_traduccion'],
            'familia' => FAMILIAS[$f['familia_principal']], 'nivel' => NIVELES[$f['nivel']],
            'titulares' => $f['titulares'] ? explode('; ', $f['titulares']) : [], 'sin_titular' => !$f['titulares'],
            'afirmaciones' => $afs,
        ];
    }
    return ['filtros' => ['familia' => $fam ? FAMILIAS[$fam] : 'todas', 'nivel' => $niv ? NIVELES[$niv] : 'todos',
                          'solo_sin_titular' => $sinTit],
            'total' => count($cargos), 'cargos' => $cargos,
            'nota' => 'Lista vacía = «sin resultados en esta consulta», no que el cargo no exista. Los códigos DEMO- son simulados.'];
}

function tool_ver_afirmaciones(array $a): array
{
    $codigo = strtoupper(trim((string)($a['codigo'] ?? '')));
    if (in_array($codigo, ['ORG', 'ORGANIZACION', 'ORGANIZACIÓN', 'LAS BAMBAS'], true)) {
        $s = ['tipo' => 'organizacion', 'id' => 1, 'codigo' => 'ORG', 'nombre' => sel('SELECT razon_social FROM organizaciones WHERE id = 1')[0]['razon_social'] ?? '', 'simulado' => 0];
    } else {
        $s = sel("SELECT 'cargo' AS tipo, id, codigo, titulo_original AS nombre, es_simulado AS simulado FROM cargos WHERE codigo = ?", [$codigo])[0]
          ?? sel("SELECT 'persona' AS tipo, id, codigo, nombre_mostrado AS nombre, es_simulada AS simulado FROM personas WHERE codigo = ?", [$codigo])[0]
          ?? null;
    }
    if (!$s) return ['codigo' => $codigo, 'encontrado' => false,
                     'nota' => 'Sin resultados en esta consulta para ese código (no significa que no exista). Usa DEMO-C-…, DEMO-P-… u ORG.'];
    $filas = sel("SELECT a.codigo, a.version, a.atributo, a.valor, a.idioma, a.traduccion_es, a.estado_evidencia, a.vigencia,
                         f.codigo AS fuente, f.titulo AS fuente_titulo, f.tipo_fuente, f.es_simulada AS fuente_simulada,
                         f.fecha_dato, f.fecha_consulta
                    FROM afirmaciones a JOIN fuentes f ON f.id = a.fuente_id
                   WHERE a.sujeto_tipo = ? AND a.sujeto_id = ? AND a.es_historico = 0
                   ORDER BY a.atributo, a.codigo", [$s['tipo'], $s['id']]);
    return ['codigo' => $s['codigo'], 'tipo' => $s['tipo'], 'nombre' => $s['nombre'], 'simulado' => (bool)$s['simulado'],
            'encontrado' => true, 'total' => count($filas), 'afirmaciones' => $filas];
}

function tool_ver_vacios(array $a = []): array
{
    $inf = auditar(db_lectura(), 1, false);
    return [
        'resumen' => $inf['resumen'],
        'celdas'  => array_map(fn($c) => ['codigo' => $c['codigo'], 'familia' => $c['familia_texto'], 'nivel' => $c['nivel_texto'],
                                          'estado' => $c['estado_texto'], 'prioridad' => $c['prioridad'],
                                          'cargos' => array_column($c['cargos'], 'codigo'), 'motivo' => $c['motivo']], $inf['celdas']),
        'vacios'  => array_map(fn($v) => ['codigo' => $v['codigo'], 'celda' => $v['celda'], 'estado' => $v['estado'],
                                          'motivo' => $v['motivo'], 'tarea_correctiva' => $v['tarea_correctiva']], $inf['vacios']),
    ];
}

function tool_ver_expediente(array $a = []): array
{
    $x = sel('SELECT e.*, o.razon_social FROM expedientes e JOIN organizaciones o ON o.id = e.organizacion_id
               WHERE e.es_historico = 0 ORDER BY e.id LIMIT 1')[0] ?? null;
    if (!$x) return ['encontrado' => false];
    $canales = sel("SELECT a.codigo, a.atributo, a.valor, a.estado_evidencia, a.vigencia, f.codigo AS fuente, f.tipo_fuente
                      FROM afirmaciones a JOIN fuentes f ON f.id = a.fuente_id
                     WHERE a.sujeto_tipo = 'organizacion' AND a.es_historico = 0
                       AND (a.atributo LIKE 'canal%' OR a.atributo LIKE '%registro%')
                     ORDER BY a.id");
    // Sin el texto libre «canal» de las acciones: no es evidencia y el agente lo copiaba como canal (ver bitacora-dia5.md).
    $acc = sel('SELECT ac.paso, ac.hito, ac.descripcion, ac.estado, af.codigo AS afirmacion
                  FROM acciones ac JOIN afirmaciones af ON af.id = ac.afirmacion_id
                 WHERE ac.expediente_id = ? ORDER BY ac.paso', [$x['id']]);
    return [
        'cliente' => $x['cliente'], 'organizacion' => $x['razon_social'], 'pais' => $x['pais'], 'sector' => $x['sector'],
        'oferta' => $x['oferta'], 'relacion_actual' => $x['relacion_actual'], 'area_interes' => $x['area_interes'],
        'ruta' => $x['ruta'], 'objetivo' => $x['objetivo'],
        'canales_oficiales_y_requisitos' => $canales,
        'acciones_r01' => $acc,
        'nota' => 'Las acciones R01 son los seis hitos del expediente con su estado. Los únicos canales oficiales son los de canales_oficiales_y_requisitos. Los códigos DEMO- son simulados.',
    ];
}

/** Declaraciones de funciones para Gemini (subconjunto OpenAPI). */
function declaraciones_herramientas(): array
{
    return [
        ['name' => 'buscar_cargos',
         'description' => 'Busca cargos de la organización del caso por familia, nivel y titularidad. Devuelve código, título original, traducción, titulares y las afirmaciones del cargo con su estado de evidencia. Solo lectura.',
         'parameters' => ['type' => 'OBJECT', 'properties' => [
             'familia' => ['type' => 'STRING', 'description' => 'compras_bienes, procura_proyectos o usuario_tecnico (también «compras», «contratos», «procura», «mantenimiento»). Vacío = todas.'],
             'nivel' => ['type' => 'STRING', 'description' => 'gerencia, jefatura o profesional. Vacío = todos.'],
             'solo_sin_titular' => ['type' => 'BOOLEAN', 'description' => 'true = solo cargos sin ninguna persona vinculada.'],
         ]]],
        ['name' => 'ver_afirmaciones',
         'description' => 'Devuelve las afirmaciones vigentes de un cargo (DEMO-C-…), una persona (DEMO-P-…) o de la organización (ORG), con estado de evidencia, vigencia, fuente y fechas. Solo lectura.',
         'parameters' => ['type' => 'OBJECT', 'properties' => [
             'codigo' => ['type' => 'STRING', 'description' => 'Código del cargo, de la persona, u ORG para la organización.'],
         ], 'required' => ['codigo']]],
        ['name' => 'ver_vacios',
         'description' => 'Resultado del auditor de vacíos (código sin IA): las nueve celdas familia × nivel con su estado, y cada vacío con motivo y tarea correctiva. Solo lectura.'],
        ['name' => 'ver_expediente',
         'description' => 'Ficha del caso: cliente, oferta, ruta, objetivo, canales oficiales y requisitos registrados, y las seis acciones R01 con su estado. Solo lectura.'],
    ];
}

function ejecutar_herramienta(string $nombre, array $args): array
{
    try {
        return match ($nombre) {
            'buscar_cargos'    => tool_buscar_cargos($args),
            'ver_afirmaciones' => tool_ver_afirmaciones($args),
            'ver_vacios'       => tool_ver_vacios($args),
            'ver_expediente'   => tool_ver_expediente($args),
            default            => ['error' => "La herramienta «{$nombre}» no existe. Este agente solo tiene herramientas de lectura."],
        };
    } catch (Throwable $ex) {
        return ['error' => $ex->getMessage()];
    }
}

/** Carga la versión más alta de prompts/estratega_vN.md → [prompt, 'estratega_vN']. */
function cargar_prompt_estratega(): array
{
    $dir = dirname(__DIR__, 2) . '/prompts';
    $mejor = 0;
    foreach (glob($dir . '/estratega_v*.md') ?: [] as $f) {
        if (preg_match('/estratega_v(\d+)\.md$/', $f, $m) && (int)$m[1] > $mejor) $mejor = (int)$m[1];
    }
    if (!$mejor) throw new RuntimeException('No hay ningún prompts/estratega_vN.md.');
    $md = file_get_contents("$dir/estratega_v$mejor.md");
    if (!preg_match('/<!-- PROMPT -->(.*)<!-- \/PROMPT -->/s', $md, $m)) throw new RuntimeException("estratega_v$mejor.md no tiene el bloque PROMPT.");
    return [trim($m[1]), "estratega_v$mejor"];
}

/** generateContent con modelos de respaldo (cuota gratuita por modelo, saturación 503). $modelo queda con el que respondió. */
function gemini_generar(array $cuerpo, string &$modelo): array
{
    $clave = env('GEMINI_API_KEY');
    if ($clave === '') throw new RuntimeException('Falta GEMINI_API_KEY en .env.');
    $modelos = [$modelo];
    foreach (array_filter(array_map('trim', explode(',', env('AGENTE_MODELOS_RESPALDO', 'gemini-3.1-flash-lite,gemini-flash-lite-latest')))) as $m) {
        if (!in_array($m, $modelos, true)) $modelos[] = $m;
    }
    $ultimo = null;
    foreach ($modelos as $m) {
        try {
            $r = http_post_json('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($m) . ':generateContent',
                                $cuerpo, ['x-goog-api-key: ' . $clave]);
            $modelo = $m;
            return $r;
        } catch (RuntimeException $ex) {
            $ultimo = $ex;
            if (!preg_match('/HTTP (429|500|503)|No se pudo conectar/', $ex->getMessage())) throw $ex;
        }
    }
    throw $ultimo;
}

/**
 * Un turno del agente: la pregunta, las rondas de llamadas a herramientas y la respuesta final.
 * $contents: historial de Gemini de la conversación (se conserva en la sesión PHP, con las firmas de pensamiento).
 * Devuelve ['texto', 'traza' => [[nombre, argumentos, resultado]], 'contents', 'modelo', 'prompt_version'].
 */
function agente_turno(array $contents, string $pregunta): array
{
    [$prompt, $version] = cargar_prompt_estratega();
    $modelo = env('AGENTE_MODEL', 'gemini-3.5-flash-lite');
    $contents[] = ['role' => 'user', 'parts' => [['text' => $pregunta]]];
    $traza = [];
    $texto = '';
    for ($ronda = 1; $ronda <= AGENTE_MAX_RONDAS; $ronda++) {
        $r = gemini_generar([
            'systemInstruction' => ['parts' => [['text' => $prompt]]],
            'contents' => $contents,
            'tools' => [['functionDeclarations' => declaraciones_herramientas()]],
            'generationConfig' => ['temperature' => 0.2, 'thinkingConfig' => ['thinkingLevel' => env('AGENTE_PENSAMIENTO', 'minimal')]],
        ], $modelo);
        $cand = $r['candidates'][0] ?? null;
        $content = $cand['content'] ?? null;
        if (!$content || empty($content['parts'])) {
            throw new RuntimeException('El modelo no devolvió contenido (' . ($cand['finishReason'] ?? 'sin motivo') . ').');
        }
        $content['role'] = 'model';
        foreach ($content['parts'] as &$parte) {     // json_decode convierte {} en []: Gemini exige un objeto en «args»
            if (isset($parte['functionCall']) && empty($parte['functionCall']['args'])) $parte['functionCall']['args'] = new stdClass();
        }
        unset($parte);
        $contents[] = $content;                      // se devuelve tal cual (incluye thoughtSignature de Gemini 3)
        $llamadas = array_values(array_filter($content['parts'], fn($p) => isset($p['functionCall'])));
        if (!$llamadas) {
            $texto = trim(implode('', array_map(fn($p) => empty($p['thought']) ? ($p['text'] ?? '') : '', $content['parts'])));
            break;
        }
        $respuestas = [];
        foreach ($llamadas as $p) {
            $fc = $p['functionCall'];
            $args = is_array($fc['args'] ?? null) ? $fc['args'] : (array)($fc['args'] ?? []);
            $res = ejecutar_herramienta((string)$fc['name'], $args);
            $traza[] = ['nombre' => $fc['name'], 'argumentos' => $args, 'resultado' => $res];
            $fr = ['name' => $fc['name'], 'response' => ['resultado' => $res]];
            if (isset($fc['id'])) $fr['id'] = $fc['id'];
            $respuestas[] = ['functionResponse' => $fr];
        }
        $contents[] = ['role' => 'user', 'parts' => $respuestas];
    }
    if ($texto === '') $texto = 'El agente agotó el máximo de ' . AGENTE_MAX_RONDAS . ' consultas sin dar una respuesta final. Vuelve a preguntar de forma más concreta.';
    return ['texto' => $texto, 'traza' => $traza, 'contents' => $contents, 'modelo' => $modelo, 'prompt_version' => $version];
}

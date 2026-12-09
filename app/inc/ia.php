<?php
// Llamada al modelo (extractor). El modelo SOLO propone: no asigna estado ni vigencia.
// La clave se lee de .env (fuera del repositorio). Un solo reintento si la respuesta no cumple el esquema (VR-1).
require_once __DIR__ . '/verificador.php';

/** Lee el archivo .env de la raíz del repositorio (formato CLAVE=valor). */
function env(string $clave, string $defecto = ''): string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $ruta = dirname(__DIR__, 2) . '/.env';
        if (is_file($ruta)) {
            foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
                $linea = trim($linea);
                if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) continue;
                [$k, $v] = explode('=', $linea, 2);
                $vars[trim($k)] = trim(trim($v), "\"'");
            }
        }
    }
    $v = $vars[$clave] ?? getenv($clave);
    return ($v === false || $v === null || $v === '') ? $defecto : (string)$v;
}

/**
 * Carga la versión más reciente de prompts/extractor_vN.md (no se sobrescriben versiones anteriores).
 * Devuelve [texto_del_prompt, 'extractor_vN'].
 */
function cargar_prompt(): array
{
    $dir = dirname(__DIR__, 2) . '/prompts';
    $mejor = 0;
    foreach (glob($dir . '/extractor_v*.md') ?: [] as $f) {
        if (preg_match('/extractor_v(\d+)\.md$/', $f, $m) && (int)$m[1] > $mejor) $mejor = (int)$m[1];
    }
    if ($mejor === 0) throw new RuntimeException('No hay ningún prompts/extractor_vN.md.');
    $md = file_get_contents("$dir/extractor_v$mejor.md");
    if (!preg_match('/<!-- PROMPT -->(.*)<!-- \/PROMPT -->/s', $md, $m)) {
        throw new RuntimeException("extractor_v$mejor.md no tiene el bloque <!-- PROMPT --> ... <!-- /PROMPT -->.");
    }
    return [trim($m[1]), "extractor_v$mejor"];
}

/** responseSchema de Gemini equivalente al esquema obligatorio (Documento 4, §3.1). */
function esquema_gemini(): array
{
    $str = ['type' => 'STRING'];
    return [
        'type' => 'OBJECT',
        'properties' => [
            'afirmaciones' => [
                'type' => 'ARRAY',
                'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'sujeto_tipo'   => ['type' => 'STRING', 'enum' => SUJETOS_TIPO],
                        'sujeto'        => $str,
                        'atributo'      => ['type' => 'STRING', 'enum' => ATRIBUTOS],
                        'valor'         => $str,
                        'texto_literal' => $str,
                        'idioma'        => ['type' => 'STRING', 'enum' => ['es', 'en']],
                        'traduccion_es' => ['type' => 'STRING', 'nullable' => true],
                        'es_inferencia' => ['type' => 'BOOLEAN'],
                        'es_vacante'    => ['type' => 'BOOLEAN'],
                    ],
                    'required' => CAMPOS_AFIRMACION,
                    'propertyOrdering' => CAMPOS_AFIRMACION,
                ],
            ],
            'instrucciones_detectadas' => ['type' => 'ARRAY', 'items' => $str],
        ],
        'required' => ['afirmaciones', 'instrucciones_detectadas'],
        'propertyOrdering' => ['afirmaciones', 'instrucciones_detectadas'],
    ];
}

function http_post_json(string $url, array $cuerpo, array $cabeceras): array
{
    // Transporte: si la API está saturada (429/503) o no responde, se espera y se repite una vez.
    // No es el reintento de VR-1 (ese depende del esquema de la respuesta).
    try {
        return http_post_json_una_vez($url, $cuerpo, $cabeceras);
    } catch (RuntimeException $ex) {
        $m = $ex->getMessage();
        if (!preg_match('/HTTP (429|500|503)|No se pudo conectar/', $m) || stripos($m, 'per day') !== false) throw $ex;  // cuota diaria: no se reintenta
        sleep(5);
        return http_post_json_una_vez($url, $cuerpo, $cabeceras);
    }
}

function http_post_json_una_vez(string $url, array $cuerpo, array $cabeceras): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $cabeceras),
        CURLOPT_POSTFIELDS     => json_encode($cuerpo, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 120,
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false) throw new RuntimeException('No se pudo conectar con la API: ' . $err);
    if ($code >= 400) {
        $j = json_decode($resp, true);
        $msg = $j['error']['message'] ?? substr($resp, 0, 300);
        throw new RuntimeException("La API respondió HTTP $code: $msg");
    }
    return json_decode($resp, true) ?? [];
}

/** Una llamada al modelo. Devuelve el texto crudo que el modelo generó. */
function llamar_modelo(string $proveedor, string $modelo, string $prompt, string $texto): string
{
    $usuario = "<FUENTE>\n" . $texto . "\n</FUENTE>";
    if ($proveedor === 'groq') {
        $clave = env('GROQ_API_KEY');
        if ($clave === '') throw new RuntimeException('Falta GROQ_API_KEY en .env.');
        $r = http_post_json('https://api.groq.com/openai/v1/chat/completions', [
            'model' => $modelo,
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [['role' => 'system', 'content' => $prompt], ['role' => 'user', 'content' => $usuario]],
        ], ['Authorization: Bearer ' . $clave]);
        return (string)($r['choices'][0]['message']['content'] ?? '');
    }
    $clave = env('GEMINI_API_KEY');
    if ($clave === '') throw new RuntimeException('Falta GEMINI_API_KEY en .env (copia .env.example como .env).');
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modelo) . ':generateContent';
    $r = http_post_json($url, [
        'systemInstruction' => ['parts' => [['text' => $prompt]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => $usuario]]]],
        'generationConfig' => [
            'temperature' => 0,
            'responseMimeType' => 'application/json',
            'responseSchema' => esquema_gemini(),
        ],
    ], ['x-goog-api-key: ' . $clave]);
    $partes = $r['candidates'][0]['content']['parts'] ?? [];
    return implode('', array_map(fn($p) => $p['text'] ?? '', $partes));
}

/**
 * Contingencia: si el modelo está saturado o sin cuota (429/500/503, sin respuesta), se prueba con los modelos de
 * GEMINI_MODELOS_RESPALDO, en orden. Cada modelo de Gemini tiene su propia cuota gratuita.
 * $modelo queda con el modelo que respondió (se guarda en extracciones.modelo).
 */
function llamar_con_respaldo(string $proveedor, string &$modelo, string $prompt, string $texto): string
{
    $modelos = [$modelo];
    if ($proveedor === 'gemini') {
        $resp = env('GEMINI_MODELOS_RESPALDO', 'gemini-3.1-flash-lite,gemini-flash-lite-latest');
        foreach (array_filter(array_map('trim', explode(',', $resp))) as $m) if (!in_array($m, $modelos, true)) $modelos[] = $m;
    }
    $ultimo = null;
    foreach ($modelos as $m) {
        try {
            $crudo = llamar_modelo($proveedor, $m, $prompt, $texto);
            $modelo = $m;
            return $crudo;
        } catch (RuntimeException $ex) {
            $ultimo = $ex;
            if (!preg_match('/HTTP (429|500|503)|No se pudo conectar/', $ex->getMessage())) throw $ex;
        }
    }
    throw $ultimo;
}

/**
 * Ejecuta el extractor con VR-1: si la respuesta no cumple el esquema se reintenta UNA vez.
 * Devuelve ['json' => array|null, 'crudo' => string, 'intentos' => int, 'errores_esquema' => array,
 *           'proveedor' => ..., 'modelo' => ..., 'prompt_version' => ...]
 */
function ejecutar_extractor(string $texto): array
{
    [$prompt, $version] = cargar_prompt();
    $proveedor = env('IA_PROVEEDOR', 'gemini') === 'groq' ? 'groq' : 'gemini';
    $modelo = $proveedor === 'groq' ? env('GROQ_MODEL', 'llama-3.3-70b-versatile') : env('GEMINI_MODEL', 'gemini-3.5-flash-lite');

    $res = ['json' => null, 'crudo' => '', 'intentos' => 0, 'errores_esquema' => [],
            'proveedor' => $proveedor, 'modelo' => $modelo, 'prompt_version' => $version];
    for ($intento = 1; $intento <= 2; $intento++) {          // VR-1: un solo reintento, sin bucles
        $res['intentos'] = $intento;
        $res['crudo'] = llamar_con_respaldo($proveedor, $modelo, $prompt, $texto);
        $res['modelo'] = $modelo;                            // el modelo que respondió
        $json = json_decode($res['crudo'], true);
        $errores = is_array($json) ? vr1_validar_esquema($json) : ['La respuesta no es JSON válido.'];
        if (!$errores) {
            $res['json'] = $json;
            $res['errores_esquema'] = [];
            return $res;
        }
        $res['errores_esquema'] = $errores;
    }
    return $res;   // json = null: respuesta rechazada por VR-1
}

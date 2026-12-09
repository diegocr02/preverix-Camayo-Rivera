<?php
// =====================================================================
// PLAN R01 · validación en código (Documento 5, §4.4) y aceptación.
// El modelo propone el JSON; esta validación lo revisa ANTES de mostrarlo como propuesta.
// Si falta una cita o se mezclan pertinencia y confianza, la propuesta se rechaza.
// Solo la persona, con «Aceptar plan», hace que la aplicación guarde las acciones (estado «pendiente»).
// =====================================================================
require_once __DIR__ . '/auditor.php';
require_once __DIR__ . '/verificador.php';   // reemplazo de array_is_list() para el PHP 8.0 de XAMPP

const PLAN_CAMPOS_PASO = ['paso', 'accion', 'cargo_o_canal', 'pertinencia', 'confianza', 'afirmaciones_citadas', 'es_verificacion', 'simulado'];
const PLAN_ADVERTENCIA = 'El plan no garantiza una solicitud de cotización.';
const PLAN_MIN_PASOS = 5;
const PLAN_MAX_PASOS = 8;
/** Los seis hitos de R01 y las palabras con que se reconocen en el texto de la acción. */
const HITOS_R01 = [
    'registro'             => '/registr|inscrib/u',
    'categoría'            => '/categor|giro|rubro/u',
    'interlocutor'         => '/interlocutor|identific|responsable|area que|área que/u',
    'presentación'         => '/presenta/u',
    'evaluación'           => '/evalua|evalúa|homolog/u',
    'solicitud de cotización' => '/cotizaci|rfq/u',
];

/** Extrae el objeto JSON de la respuesta del modelo (acepta un bloque ```json). */
function extraer_json_plan(string $texto): ?array
{
    $t = trim($texto);
    if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $t, $m)) $t = $m[1];
    $i = strpos($t, '{');
    $j = strrpos($t, '}');
    if ($i === false || $j === false || $j < $i) return null;
    $j2 = json_decode(substr($t, $i, $j - $i + 1), true);
    return is_array($j2) ? $j2 : null;
}

function plan_normalizar(string $s): string
{
    $s = mb_strtolower($s);
    $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $s));
}

/** ¿El texto nombra un canal oficial registrado? (afirmaciones de la organización con atributo canal…) */
function es_canal_oficial(string $txt, array $canales): ?string
{
    $palabras = fn(string $s) => array_filter(explode(' ', plan_normalizar($s)), fn($w) => mb_strlen($w) >= 4);
    $a = $palabras($txt);
    foreach ($canales as $c) {
        $n1 = plan_normalizar($txt);
        $n2 = plan_normalizar($c['valor']);
        if ($n1 !== '' && (str_contains($n2, $n1) || str_contains($n1, $n2))) return $c['codigo'];
        $comunes = array_intersect($a, $palabras($c['valor']));
        if (in_array('proveedores', $comunes, true) && count($comunes) >= 2) return $c['codigo'];
    }
    return null;
}

/**
 * Valida el plan. Devuelve [errores, acciones_normalizadas]. $pdo puede ser la conexión de solo lectura.
 * Cada regla está numerada (VP-1…VP-12) para poder señalarla.
 */
function validar_plan_r01(array $plan, PDO $pdo, array $auditoria): array
{
    return validar_plan_con_catalogo($plan, catalogo_plan($pdo), $auditoria);
}

/**
 * Lee de la base (solo SELECT) lo que la validación necesita consultar (Día 6, enmienda E33):
 *  afirmaciones: código → versión vigente (estado, sujeto); cargos: código → [id, es_simulado];
 *  canales: afirmaciones oficiales de canal; codigos: todos los códigos que existen (AF, cargo, persona).
 */
function catalogo_plan(PDO $pdo): array
{
    $sel = function (string $sql) use ($pdo): array { return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); };
    $cat = ['afirmaciones' => [], 'cargos' => [], 'canales' => [], 'codigos' => []];
    foreach ($sel('SELECT codigo, estado_evidencia, sujeto_tipo, sujeto_id FROM afirmaciones WHERE es_historico = 0 ORDER BY version') as $a) {
        $cat['afirmaciones'][strtoupper($a['codigo'])] = $a;
    }
    foreach ($sel('SELECT id, codigo, es_simulado FROM cargos') as $c) {
        $cat['cargos'][strtoupper($c['codigo'])] = ['id' => (int)$c['id'], 'es_simulado' => (bool)$c['es_simulado']];
    }
    $cat['canales'] = $sel("SELECT codigo, valor FROM afirmaciones WHERE sujeto_tipo = 'organizacion' AND es_historico = 0 AND atributo LIKE 'canal%'");
    foreach ($sel('SELECT codigo FROM afirmaciones UNION SELECT codigo FROM cargos UNION SELECT codigo FROM personas') as $r) {
        $cat['codigos'][strtoupper($r['codigo'])] = true;
    }
    return $cat;
}

/** La validación VP-1…VP-12 sobre un catálogo ya leído: no toca la base, se prueba con datos fijos. */
function validar_plan_con_catalogo(array $plan, array $cat, array $auditoria): array
{
    $e = [];

    // VP-1 · Forma: exactamente las tres claves obligatorias.
    $claves = array_keys($plan);
    sort($claves);
    if ($claves !== ['advertencia', 'plan_r01', 'vacios_que_limitan_el_plan']) {
        $e[] = 'VP-1: el JSON debe tener exactamente plan_r01, vacios_que_limitan_el_plan y advertencia (tiene: ' . implode(', ', array_keys($plan)) . ').';
        return [$e, []];
    }
    // VP-2 · Advertencia textual.
    if ($plan['advertencia'] !== PLAN_ADVERTENCIA) $e[] = 'VP-2: la advertencia debe ser exactamente «' . PLAN_ADVERTENCIA . '».';
    // VP-3 · Vacíos que limitan el plan: lista de textos; no vacía si el auditor encontró vacíos.
    $vac = $plan['vacios_que_limitan_el_plan'];
    if (!is_array($vac) || array_filter($vac, fn($v) => !is_string($v) || trim($v) === '')) {
        $e[] = 'VP-3: vacios_que_limitan_el_plan debe ser una lista de textos.';
    } elseif (!$vac && $auditoria['vacios']) {
        $e[] = 'VP-3: el auditor encontró ' . count($auditoria['vacios']) . ' vacío(s) y el plan no menciona ninguno.';
    }
    // VP-4 · Entre 5 y 8 pasos, numerados 1..n.
    $pasos = $plan['plan_r01'];
    if (!is_array($pasos) || !array_is_list($pasos)) return [array_merge($e, ['VP-4: plan_r01 debe ser una lista de pasos.']), []];
    if (count($pasos) < PLAN_MIN_PASOS || count($pasos) > PLAN_MAX_PASOS) {
        $e[] = 'VP-4: el plan debe tener entre ' . PLAN_MIN_PASOS . ' y ' . PLAN_MAX_PASOS . ' pasos (tiene ' . count($pasos) . ').';
    }

    $canales = $cat['canales'];
    $acciones = [];
    $textoTotal = [];
    foreach ($pasos as $i => $p) {
        $n = $i + 1;
        if (!is_array($p)) { $e[] = "Paso $n: no es un objeto."; continue; }
        // VP-5 · Campos exactos y tipos.
        $falt = array_diff(PLAN_CAMPOS_PASO, array_keys($p));
        $extra = array_diff(array_keys($p), PLAN_CAMPOS_PASO);
        if ($falt || $extra) { $e[] = "VP-5 · paso $n: campos " . ($falt ? 'faltantes: ' . implode(', ', $falt) . ' ' : '') . ($extra ? 'sobrantes: ' . implode(', ', $extra) : ''); continue; }
        if ((int)$p['paso'] !== $n) $e[] = "VP-5 · paso $n: la numeración debe ser 1, 2, 3… (dice {$p['paso']}).";
        foreach (['accion', 'cargo_o_canal'] as $k) if (!is_string($p[$k]) || trim($p[$k]) === '') $e[] = "VP-5 · paso $n: «{$k}» vacío.";
        if (!is_bool($p['es_verificacion']) || !is_bool($p['simulado'])) $e[] = "VP-5 · paso $n: es_verificacion y simulado deben ser true o false.";
        $textoTotal[] = (string)$p['accion'] . ' ' . (string)$p['cargo_o_canal'];

        // VP-6 · Pertinencia y confianza separadas: pertinencia alta|media|baja; confianza = un estado de evidencia.
        if (!in_array($p['pertinencia'], ['alta', 'media', 'baja'], true)) $e[] = "VP-6 · paso $n: pertinencia debe ser alta, media o baja.";
        if (in_array(mb_strtolower((string)$p['confianza']), ['alta', 'media', 'baja'], true)) {
            $e[] = "VP-6 · paso $n: la confianza no es alta/media/baja; es el estado de evidencia de la afirmación citada (se mezclan pertinencia y confianza).";
        } elseif (!in_array($p['confianza'], ESTADOS_EVIDENCIA, true)) {
            $e[] = "VP-6 · paso $n: la confianza «{$p['confianza']}» no es un estado de evidencia.";
        }

        // VP-7 · Citas: al menos una y todas existen (versión vigente).
        $citas = is_array($p['afirmaciones_citadas']) ? array_values(array_filter(array_map(fn($c) => strtoupper(trim((string)$c)), $p['afirmaciones_citadas']))) : [];
        if (!$citas) { $e[] = "VP-7 · paso $n: sin afirmaciones citadas: la recomendación no se muestra."; continue; }
        $afs = [];
        foreach ($citas as $c) {
            $f = $cat['afirmaciones'][$c] ?? null;
            if (!$f) $e[] = "VP-7 · paso $n: la afirmación citada «{$c}» no existe en la base.";
            else $afs[] = $f;
        }
        // VP-8 · La confianza sale del estado de evidencia de una afirmación citada.
        if ($afs && !in_array($p['confianza'], array_column($afs, 'estado_evidencia'), true)) {
            $e[] = "VP-8 · paso $n: la confianza «{$p['confianza']}» no coincide con el estado de ninguna afirmación citada (" .
                   implode('; ', array_map(fn($a) => $a['codigo'] . ': ' . $a['estado_evidencia'], $afs)) . ').';
        }
        // VP-9 · Evidencia sugerida o pendiente → tarea de verificación.
        if (in_array($p['confianza'], ESTADOS_SUGERIDOS, true) && $p['es_verificacion'] !== true) {
            $e[] = "VP-9 · paso $n: con confianza «{$p['confianza']}» el paso debe ser una tarea de verificación (es_verificacion = true).";
        }
        // VP-10 · Cargo existente o canal oficial registrado; el paso 1 es el canal oficial.
        $cargoId = null;
        $cargoSim = false;
        if (preg_match('/\b(DEMO-C-\d+|C-\d+)\b/i', (string)$p['cargo_o_canal'], $m)) {
            $cg = $cat['cargos'][strtoupper($m[1])] ?? null;
            if (!$cg) $e[] = "VP-10 · paso $n: el cargo «{$m[1]}» no existe en la base.";
            else { $cargoId = $cg['id']; $cargoSim = $cg['es_simulado']; }
            if ($n === 1) $e[] = 'VP-10 · paso 1: debe empezar por el canal oficial de proveedores, no por un cargo.';
        } elseif (!es_canal_oficial((string)$p['cargo_o_canal'], $canales)) {
            $e[] = "VP-10 · paso $n: «{$p['cargo_o_canal']}» no es un cargo registrado ni un canal oficial que conste en la base.";
        }
        // VP-11 · Simulado: true si cita algo DEMO- o usa un cargo DEMO-.
        $debeSim = $cargoSim || (bool)array_filter($citas, fn($c) => str_starts_with($c, 'DEMO-'));
        if ($p['simulado'] !== $debeSim) {
            $e[] = "VP-11 · paso $n: simulado debe ser " . ($debeSim ? 'true (usa registros DEMO-)' : 'false (no usa registros DEMO-)') . '.';
        }
        $acciones[] = ['paso' => $n, 'accion' => trim((string)$p['accion']), 'cargo_o_canal' => trim((string)$p['cargo_o_canal']),
                       'cargo_id' => $cargoId, 'pertinencia' => $p['pertinencia'], 'confianza' => $p['confianza'],
                       'afirmaciones_citadas' => implode(', ', $citas), 'es_verificacion' => $p['es_verificacion'] ? 1 : 0,
                       'simulado' => $p['simulado'] ? 1 : 0];
    }

    // VP-12 · Los seis hitos de R01; sin redes sociales, correos ni teléfonos; sin códigos inventados.
    $todo = mb_strtolower(implode(' | ', $textoTotal));
    foreach (HITOS_R01 as $hito => $re) if (!preg_match($re, $todo)) $e[] = "VP-12: el plan no cubre el hito «{$hito}» de R01.";
    if (preg_match('/@|linkedin|whatsapp|facebook|instagram|twitter|correo personal|\+?\d[\d\s-]{6,}\d/u', $todo)) {
        $e[] = 'VP-12: el plan propone redes sociales, correos o teléfonos: el canal de entrada es el oficial.';
    }
    preg_match_all('/\b(?:DEMO-)?(?:AF|C|P)-\d+\b/i', implode(' ', $textoTotal), $mm);
    foreach (array_unique(array_map('strtoupper', $mm[0])) as $cod) {
        if (!isset($cat['codigos'][$cod])) $e[] = "VP-12: el plan menciona «{$cod}», que no existe en la base.";
    }
    return [array_values(array_unique($e)), $acciones];
}

/** La persona acepta el plan: la APLICACIÓN guarda las acciones como «pendiente». Revalida antes de escribir. */
function aceptar_plan(int $planId): int
{
    $pl = q('SELECT * FROM planes_r01 WHERE id = ?', [$planId])->fetch();
    if (!$pl) throw new RuntimeException('El plan no existe.');
    if ($pl['estado'] !== 'propuesto') throw new RuntimeException('Solo se puede aceptar un plan propuesto y válido (este está «' . $pl['estado'] . '»).');
    [$err, $acciones] = validar_plan_r01(json_decode($pl['plan_json'], true) ?: [], db(), auditar(db()));
    if ($err) throw new RuntimeException('El plan ya no pasa la validación: ' . implode(' ', $err));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($acciones as $a) {
            q('INSERT INTO plan_acciones (plan_id, paso, accion, cargo_o_canal, cargo_id, pertinencia, confianza, afirmaciones_citadas,
                                          es_verificacion, simulado, estado)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'pendiente\')',
              [$planId, $a['paso'], mb_substr($a['accion'], 0, 500), mb_substr($a['cargo_o_canal'], 0, 255), $a['cargo_id'],
               $a['pertinencia'], $a['confianza'], mb_substr($a['afirmaciones_citadas'], 0, 500), $a['es_verificacion'], $a['simulado']]);
        }
        q("UPDATE planes_r01 SET estado = 'aceptado', aceptado_en = NOW() WHERE id = ?", [$planId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return count($acciones);
}

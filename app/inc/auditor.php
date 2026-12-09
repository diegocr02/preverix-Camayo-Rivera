<?php
// =====================================================================
// AUDITOR DE VACÍOS (Día 5 · Documento 5, sección 3). Código sin IA.
// Recorre las nueve celdas de la matriz familia × nivel (D0, sección F), cuenta las afirmaciones
// vigentes que apuntan a cargos de cada celda y decide el estado de la celda con reglas fijas.
// Nunca declara cobertura total: si no hay vacíos devuelve la FRASE_CIERRE, textual.
// La salida sigue el contrato de design.md §3.2: celdas, vacios[{celda_id, codigo, motivo, tarea_correctiva}], resumen.
// =====================================================================
require_once __DIR__ . '/util.php';

const ESTADOS_CELDA = [
    'no_aplica'             => 'No aplica',
    'sin_evidencia'         => 'Sin evidencia',
    'solo_sugerida'         => 'Solo sugerida',
    'evidencia_parcial'     => 'Evidencia parcial',
    'con_evidencia_cliente' => 'Con evidencia del cliente',
];
const ESTADOS_CON_VACIO = ['sin_evidencia', 'solo_sugerida', 'evidencia_parcial'];
const FRASE_CIERRE = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.';

/** Estados que cuentan como evidencia del cliente (siempre con vigencia «Vigente con evidencia»). */
const ESTADOS_CLIENTE = ['Confirmado por el cliente', 'Corroborado por fuentes independientes'];
/** Estados que por sí solos solo sugieren. */
const ESTADOS_SUGERIDOS = ['Sugerido por PREVERIX', 'Pendiente o en conflicto'];

/** Código corto de una celda: el crítico del D0 (C1, C2, C3) o familia-nivel (p. ej. PP-GER). */
function codigo_celda(array $c): string
{
    if (!empty($c['codigo_critico'])) return $c['codigo_critico'];
    $f = ['compras_bienes' => 'CB', 'procura_proyectos' => 'PP', 'usuario_tecnico' => 'UT'][$c['familia']];
    $n = ['gerencia' => 'GER', 'jefatura' => 'JEF', 'profesional' => 'PRO'][$c['nivel']];
    return "$f-$n";
}

/**
 * Regla en código de la sección 3: decide el estado de UNA celda a partir de sus afirmaciones vigentes.
 * $afs: lista de ['codigo','estado_evidencia','vigencia'].
 */
function estado_celda(string $aplicabilidad, array $afs): string
{
    if ($aplicabilidad === 'no_aplica') return 'no_aplica';
    if (!$afs) return 'sin_evidencia';
    foreach ($afs as $a) {
        if (in_array($a['estado_evidencia'], ESTADOS_CLIENTE, true) && $a['vigencia'] === 'Vigente con evidencia') {
            return 'con_evidencia_cliente';
        }
    }
    foreach ($afs as $a) {
        if (!in_array($a['estado_evidencia'], ESTADOS_SUGERIDOS, true)) return 'evidencia_parcial';
    }
    return 'solo_sugerida';
}

/** Motivo legible del estado, con los códigos de las afirmaciones que lo explican. */
function motivo_celda(string $estado, array $cargos, array $afs): string
{
    $cods = fn(array $lista) => implode(', ', array_unique(array_column($lista, 'codigo')));
    switch ($estado) {
        case 'sin_evidencia':
            return $cargos
                ? 'Hay ' . count($cargos) . ' cargo(s) registrados (' . implode(', ', array_column($cargos, 'codigo')) . '), pero ninguna afirmación vigente los respalda.'
                : 'Sin resultados en esta consulta: no hay cargos ni afirmaciones vigentes registrados en esta celda.';
        case 'solo_sugerida':
            return 'Todas sus afirmaciones son inferencias o están en conflicto (' . $cods($afs) . '): ninguna es un hecho comprobado.';
        case 'evidencia_parcial':
            $cliente = array_filter($afs, fn($a) => in_array($a['estado_evidencia'], ESTADOS_CLIENTE, true));
            $otras = array_filter($afs, fn($a) => !in_array($a['estado_evidencia'], ESTADOS_CLIENTE, true)
                                              && !in_array($a['estado_evidencia'], ESTADOS_SUGERIDOS, true));
            $m = 'Hay evidencia de tercero, declarada por el profesional o validada por el usuario'
               . ($otras ? ' (' . $cods($otras) . ')' : '') . ', pero ninguna confirmada por el cliente con vigencia «Vigente con evidencia».';
            if ($cliente) $m .= ' Lo confirmado por el cliente (' . $cods($cliente) . ') tiene la vigencia pendiente.';
            return $m;
        case 'con_evidencia_cliente':
            $ok = array_filter($afs, fn($a) => in_array($a['estado_evidencia'], ESTADOS_CLIENTE, true) && $a['vigencia'] === 'Vigente con evidencia');
            return 'Evidencia del cliente vigente: ' . $cods($ok) . '.';
        default:
            return '';
    }
}

/** Tarea correctiva de un vacío. Incluye las consultas previstas en la matriz del D0 cuando existen. */
function tarea_correctiva(string $estado, array $celda, array $afs): string
{
    $zona = FAMILIAS[$celda['familia']] . ' · ' . NIVELES[$celda['nivel']];
    $cods = implode(', ', array_unique(array_column($afs, 'codigo')));
    switch ($estado) {
        case 'sin_evidencia':
            $t = "Buscar en las fuentes oficiales del cliente (página y registro de proveedores, memoria anual, organigrama publicado) los cargos de «{$zona}» y registrar la fuente con su fecha de consulta.";
            break;
        case 'solo_sugerida':
            $t = "Verificar en una fuente oficial del cliente las afirmaciones sugeridas o en conflicto ({$cods}) antes de usarlas en el plan; mientras tanto, tratarlas como tarea de verificación, no como contacto.";
            break;
        default:
            $t = "Corroborar con una fuente oficial del cliente lo que hoy solo reportan terceros, declara el profesional o tiene vigencia pendiente ({$cods}), y actualizar la fecha de consulta.";
    }
    if (!empty($celda['consulta_es']) || !empty($celda['consulta_en'])) {
        $t .= ' Consultas previstas en la matriz del D0: ' . implode(' · ', array_filter([$celda['consulta_es'] ?? '', $celda['consulta_en'] ?? ''])) . '.';
    }
    return $t;
}

/**
 * Ejecuta el auditor. Solo lee (se le puede pasar la conexión de solo lectura del agente).
 * $simularCubierto: prueba A2. Calcula como si cada celda que aplica tuviera una afirmación «Confirmado por el
 * cliente» vigente. No escribe nada en la base; el resultado se marca como simulación.
 */
function auditar(PDO $pdo, int $expedienteId = 1, bool $simularCubierto = false): array
{
    return construir_informe(datos_auditoria($pdo, $expedienteId), $expedienteId, $simularCubierto);
}

/**
 * Lee de la base las nueve celdas con sus cargos y sus afirmaciones vigentes (solo SELECT).
 * Cada elemento: la fila de celdas_matriz + 'cargos' + 'afs'.
 */
function datos_auditoria(PDO $pdo, int $expedienteId = 1): array
{
    $sel = function (string $sql, array $p = []) use ($pdo): array {
        $st = $pdo->prepare($sql);
        $st->execute($p);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    };
    $celdas = $sel("SELECT * FROM celdas_matriz WHERE expediente_id = ?
                    ORDER BY FIELD(familia,'compras_bienes','procura_proyectos','usuario_tecnico'),
                             FIELD(nivel,'gerencia','jefatura','profesional')", [$expedienteId]);
    foreach ($celdas as &$c) {
        $c['cargos'] = $sel('SELECT id, codigo, titulo_original, es_simulado FROM cargos WHERE celda_id = ? ORDER BY codigo', [$c['id']]);
        $ids = array_map('intval', array_column($c['cargos'], 'id'));
        $c['afs'] = [];
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            // Afirmaciones vigentes (no históricas) que apuntan a un cargo de la celda:
            // las del propio cargo y las de «vínculo» de las personas que ocupan ese cargo.
            $c['afs'] = $sel("SELECT a.codigo, a.estado_evidencia, a.vigencia FROM afirmaciones a
                          WHERE a.es_historico = 0 AND a.vigencia <> 'Histórico'
                            AND ((a.sujeto_tipo = 'cargo' AND a.sujeto_id IN ($in))
                              OR (a.sujeto_tipo = 'persona' AND a.atributo = 'vinculo'
                                  AND a.sujeto_id IN (SELECT v.persona_id FROM vinculos v WHERE v.cargo_id IN ($in))))
                          ORDER BY a.id", array_merge($ids, $ids));
        }
    }
    unset($c);
    return $celdas;
}

/**
 * Arma el informe del auditor a partir de datos ya leídos (Día 6, enmienda E32: separado de la base
 * para poder probarlo con datos fijos). Con $simularCubierto agrega a cada celda que aplica una
 * afirmación «Confirmado por el cliente» ficticia: no escribe nada.
 */
function construir_informe(array $celdas, int $expedienteId = 1, bool $simularCubierto = false): array
{
    $out = ['expediente_id' => $expedienteId, 'generado_en' => date('c'), 'simulacion' => $simularCubierto,
            'celdas' => [], 'vacios' => [], 'resumen' => ''];

    foreach ($celdas as $c) {
        $cargos = $c['cargos'] ?? [];
        $afs = $c['afs'] ?? [];
        $afsEval = $afs;
        if ($simularCubierto && $c['aplicabilidad'] === 'aplica') {
            $afsEval[] = ['codigo' => 'SIMULACIÓN', 'estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'Vigente con evidencia'];
        }
        $estado = estado_celda($c['aplicabilidad'], $afsEval);
        $codigo = codigo_celda($c);
        $fila = [
            'celda_id'      => (int)$c['id'],
            'codigo'        => $codigo,
            'familia'       => $c['familia'],
            'familia_texto' => FAMILIAS[$c['familia']],
            'nivel'         => $c['nivel'],
            'nivel_texto'   => NIVELES[$c['nivel']],
            'aplicabilidad' => $c['aplicabilidad'],
            'prioridad'     => $c['prioridad'],
            'critica'       => ($c['codigo_critico'] ?? null) !== null,
            'estado'        => $estado,
            'estado_texto'  => ESTADOS_CELDA[$estado],
            'num_cargos'    => count($cargos),
            'num_afirmaciones' => count($afs),
            'cargos'        => array_map(fn($x) => ['codigo' => $x['codigo'], 'titulo_original' => $x['titulo_original'],
                                                    'simulado' => (bool)$x['es_simulado']], $cargos),
            'afirmaciones'  => $afs,
            'motivo'        => $c['aplicabilidad'] === 'no_aplica'
                               ? 'No aplica: ' . $c['motivo_no_aplica']
                               : motivo_celda($estado, $cargos, $afsEval),
        ];
        $out['celdas'][] = $fila;
        if (in_array($estado, ESTADOS_CON_VACIO, true)) {
            $out['vacios'][] = [
                'celda_id'         => (int)$c['id'],
                'codigo'           => $codigo,
                'celda'            => $fila['familia_texto'] . ' · ' . $fila['nivel_texto'],
                'estado'           => $fila['estado_texto'],
                'prioridad'        => $c['prioridad'],
                'motivo'           => $fila['motivo'],
                'tarea_correctiva' => tarea_correctiva($estado, $c, $afs),
            ];
        }
    }

    // Regla de cierre: nunca «cobertura total».
    $out['resumen'] = resumen_auditoria(count($out['vacios']));
    if ($errores = validar_informe_auditor($out)) {
        throw new RuntimeException('El informe del auditor no cumple su contrato: ' . implode(' ', $errores));
    }
    return $out;
}

/** Resumen del informe: sin vacíos, la frase de cierre textual; nunca «cobertura total». */
function resumen_auditoria(int $vacios): string
{
    return $vacios === 0
        ? FRASE_CIERRE
        : "$vacios vacío(s) detectado(s) en las celdas revisadas. El auditor solo revisa las fuentes registradas.";
}

/** Validación del contrato (design.md §3.2). */
function validar_informe_auditor(array $inf): array
{
    $e = [];
    if (mb_stripos($inf['resumen'], 'cobertura total') !== false) $e[] = 'El resumen no puede declarar cobertura total.';
    if (!$inf['vacios'] && $inf['resumen'] !== FRASE_CIERRE) $e[] = 'Sin vacíos, el resumen debe ser la frase de cierre textual.';
    foreach ($inf['vacios'] as $v) {
        foreach (['celda_id', 'motivo', 'tarea_correctiva'] as $k) {
            if (empty($v[$k])) $e[] = "Un vacío no tiene «{$k}».";
        }
    }
    return $e;
}

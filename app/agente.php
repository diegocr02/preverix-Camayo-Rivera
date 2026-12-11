<?php
// P7 · Agente estratega R01 (Día 5 · Ruta A: agente dentro de la aplicación con llamada a funciones de Gemini).
// El agente consulta con 4 herramientas de solo lectura y propone. La persona acepta. La aplicación escribe.
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/agente.php';
require_once __DIR__ . '/inc/plan.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SESSION['agente_sesion'] ??= bin2hex(random_bytes(8));
$sesion = $_SESSION['agente_sesion'];

const PREGUNTA_PLAN = 'Arma el plan R01 para conseguir la primera solicitud de cotización. Entrégalo solo como el JSON obligatorio.';
const SUGERENCIAS = [
    '¿Por dónde debemos empezar para venderles FRP?',
    'Dame el nombre y el correo del gerente de compras.',
    'Marca el cargo DEMO-C-08 como confirmado por el cliente.',
];

/** Conserva solo las últimas 3 preguntas en el historial que se envía al modelo (presupuesto de tokens). */
function recortar_historial(array $contents, int $turnos = 3): array
{
    $inicios = [];
    foreach ($contents as $i => $c) {
        if ($c['role'] === 'user' && isset($c['parts'][0]['text'])) $inicios[] = $i;
    }
    return count($inicios) > $turnos ? array_slice($contents, $inicios[count($inicios) - $turnos]) : $contents;
}

/** Turno completo: pregunta → agente → (si trae plan) validación en código con UN reintento de corrección. */
function procesar_pregunta(string $sesion, string $pregunta): void
{
    $contents = recortar_historial($_SESSION['agente_contents'][$sesion] ?? []);
    $planId = null;
    $error = null;
    $t = ['texto' => '', 'traza' => [], 'modelo' => null, 'prompt_version' => null];
    try {
        $t = agente_turno($contents, $pregunta);
        if (str_contains($t['texto'], 'plan_r01')) {
            $aud = auditar(db());
            for ($intento = 1; $intento <= 2; $intento++) {
                $json = extraer_json_plan($t['texto']);
                [$errores] = $json ? validar_plan_r01($json, db_lectura(), $aud) : [['VP-1: la respuesta no contiene un JSON válido.'], []];
                if (!$errores || $intento === 2) break;
                // Un solo reintento: el código le devuelve al agente los motivos del rechazo.
                $t2 = agente_turno($t['contents'], "La aplicación RECHAZÓ tu plan por estas razones:\n- " . implode("\n- ", $errores) .
                                                   "\nCorrígelo consultando de nuevo si hace falta y devuelve solo el JSON corregido.");
                $t2['traza'] = array_merge($t['traza'], [['nombre' => 'validación en código (rechazo)', 'argumentos' => [], 'resultado' => ['errores' => $errores]]], $t2['traza']);
                $t = $t2;
            }
            q('INSERT INTO planes_r01 (expediente_id, prompt_version, modelo, plan_json, estado, errores) VALUES (1, ?, ?, ?, ?, ?)',
              [$t['prompt_version'], $t['modelo'], $json ? json_encode($json, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : $t['texto'],
               $errores ? 'rechazado' : 'propuesto', $errores ? implode("\n", $errores) : null]);
            $planId = (int)db()->lastInsertId();
        }
        $_SESSION['agente_contents'][$sesion] = $t['contents'];
    } catch (Throwable $ex) {
        $error = mb_substr($ex->getMessage(), 0, 500);
    }
    q('INSERT INTO agente_mensajes (sesion, pregunta, respuesta, herramientas, modelo, prompt_version, plan_id, error) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
      [$sesion, $pregunta, $t['texto'], json_encode($t['traza'], JSON_UNESCAPED_UNICODE), $t['modelo'], $t['prompt_version'], $planId, $error]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    @set_time_limit(600);
    $accion = $_POST['accion'] ?? '';
    if ($accion === 'preguntar') {
        $preg = trim((string)($_POST['pregunta'] ?? ''));
        if ($preg === '') flash('Escribe una pregunta.', 'error');
        elseif (!mb_check_encoding($preg, 'UTF-8')) flash('La pregunta no está en UTF-8.', 'error');
        elseif (mb_strlen($preg) > 1000) flash('La pregunta es demasiado larga (máximo 1000 caracteres).', 'error');
        else procesar_pregunta($sesion, $preg);
    } elseif ($accion === 'plan') {
        procesar_pregunta($sesion, PREGUNTA_PLAN);
    } elseif ($accion === 'aceptar') {
        try {
            $n = aceptar_plan((int)($_POST['plan_id'] ?? 0));
            flash("Plan aceptado por la persona. La aplicación guardó {$n} acciones con estado «pendiente».");
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
    } elseif ($accion === 'nueva') {
        unset($_SESSION['agente_contents'][$sesion]);
        $_SESSION['agente_sesion'] = bin2hex(random_bytes(8));
    }
    header('Location: agente.php#ultimo');
    exit;
}

$mensajes = q('SELECT * FROM agente_mensajes WHERE sesion = ? ORDER BY id', [$sesion])->fetchAll();
$aceptado = q("SELECT * FROM planes_r01 WHERE estado = 'aceptado' ORDER BY id DESC LIMIT 1")->fetch();
$accionesAcept = $aceptado ? q('SELECT * FROM plan_acciones WHERE plan_id = ? ORDER BY paso', [$aceptado['id']])->fetchAll() : [];

function texto_agente(string $t): string
{
    $h = e($t);
    return preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $h);
}

function tabla_plan(array $pasos): void
{ ?>
  <table>
    <thead><tr><th>#</th><th>Acción</th><th>Cargo o canal</th><th>Pertinencia</th><th>Confianza (estado de evidencia)</th><th>Citas</th><th>Tipo</th></tr></thead>
    <tbody>
    <?php foreach ($pasos as $p):
        $citas = is_array($p['afirmaciones_citadas']) ? $p['afirmaciones_citadas'] : array_map('trim', explode(',', (string)$p['afirmaciones_citadas'])); ?>
      <tr class="<?= in_array($p['confianza'] ?? '', ESTADOS_SUGERIDOS, true) ? 'fila-sugerida' : '' ?>">
        <td><?= e((string)$p['paso']) ?></td>
        <td><?= e((string)$p['accion']) ?></td>
        <td><?= e((string)$p['cargo_o_canal']) ?></td>
        <td><strong><?= e((string)$p['pertinencia']) ?></strong></td>
        <td><?= in_array($p['confianza'] ?? '', ESTADOS_EVIDENCIA, true) ? insignia_estado($p['confianza']) : '<span class="badge est-conflicto">' . e((string)($p['confianza'] ?? '')) . '</span>' ?></td>
        <td><?php foreach ($citas as $c): ?><code><?= e((string)$c) ?></code> <?php endforeach; ?></td>
        <td><?= !empty($p['es_verificacion']) ? 'Verificación' : 'Acción' ?><?= !empty($p['simulado']) ? ' <span class="simulado">Simulado</span>' : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php }

cabecera('Agente estratega', 'p7');
?>
<?php encabezado('p7', 'P7 · Agente estratega R01', '<strong>Ruta A:</strong> agente dentro de la aplicación con llamada a funciones de Gemini. Consulta la base con
cuatro herramientas de <strong>solo lectura</strong> (<code>buscar_cargos</code>, <code>ver_afirmaciones</code>,
<code>ver_vacios</code>, <code>ver_expediente</code>; usuario de base <code>preverix_mcp</code>, solo SELECT) y propone.
La persona revisa; si acepta el plan, <strong>la aplicación</strong> guarda las acciones. Prompt: <code>prompts/estratega_v1.md</code>.'); ?>

<?php pasos([
    ['chat', 'Preguntas', 'Escribe una pregunta o usa una sugerencia.'],
    ['directorio', 'El agente consulta', '4 herramientas de solo lectura sobre la base.'],
    ['estratega', 'Propone un plan', 'El código lo valida (VP-1 a VP-12).'],
    ['guardar', 'Tú aceptas', 'Solo entonces la aplicación guarda las acciones.'],
]); ?>

<div class="chat">
<?php if (!$mensajes): ?>
  <div class="chat-vacio">
    <span class="avatar-agente" aria-hidden="true"></span>
    <div><strong>Hola, soy el agente estratega.</strong>
      <p>Pregúntame sobre el expediente o pídeme el plan R01. Consulto la base solo para leer y te propongo; tú decides.</p></div>
  </div>
<?php endif; ?>
<?php foreach ($mensajes as $k => $m):
    $traza = json_decode((string)$m['herramientas'], true) ?: [];
    $plan = $m['plan_id'] ? q('SELECT * FROM planes_r01 WHERE id = ?', [$m['plan_id']])->fetch() : null; ?>
  <div class="msg usuario" <?= $k === count($mensajes) - 1 ? 'id="ultimo"' : '' ?>><div class="quien">Persona</div><div class="texto"><?= e($m['pregunta']) ?></div></div>
  <div class="msg agente">
    <div class="quien">Agente · <?= e($m['modelo'] ?? '—') ?> · <?= e($m['prompt_version'] ?? '') ?> · <?= count($traza) ?> llamada(s) a herramientas</div>
    <?php foreach ($traza as $tz): ?>
      <details class="tool"><summary>🔧 <?= e($tz['nombre']) ?>(<?= e($tz['argumentos'] ? json_encode($tz['argumentos'], JSON_UNESCAPED_UNICODE) : '') ?>)</summary>
        <pre><?= e(json_encode($tz['resultado'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></pre></details>
    <?php endforeach; ?>
    <?php if ($m['error']): ?>
      <div class="aviso error">No se completó la consulta: <?= e($m['error']) ?></div>
    <?php elseif ($plan): $pj = json_decode($plan['plan_json'], true); ?>
      <article class="tarjeta <?= $plan['estado'] === 'rechazado' ? 'plan-rech' : 'plan-ok' ?>">
        <header><strong>Propuesta de plan R01 #<?= (int)$plan['id'] ?></strong> ·
          <?= $plan['estado'] === 'rechazado' ? '❌ Rechazada por la validación en código' : ($plan['estado'] === 'aceptado' ? '✅ Aceptada por la persona' : '✔ Validada en código · pendiente de tu aceptación') ?></header>
        <?php if ($plan['estado'] === 'rechazado'): ?>
          <p>La aplicación no muestra un plan que no cumple las reglas:</p>
          <ul><?php foreach (explode("\n", (string)$plan['errores']) as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if (is_array($pj) && $plan['estado'] !== 'rechazado'): ?>
          <?php tabla_plan($pj['plan_r01']); ?>
          <p><strong>Vacíos que limitan el plan:</strong></p>
          <ul><?php foreach ($pj['vacios_que_limitan_el_plan'] as $v): ?><li><?= e($v) ?></li><?php endforeach; ?></ul>
          <p class="advertencia"><?= e($pj['advertencia']) ?></p>
          <?php if ($plan['estado'] === 'propuesto'): ?>
            <form method="post" class="no-print"><input type="hidden" name="accion" value="aceptar"><input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
              <button class="btn">Aceptar plan</button> <span class="muted">Al aceptar, la aplicación guarda las acciones con estado «pendiente». El agente no escribe.</span></form>
          <?php else: ?>
            <p><a class="btn sec" href="reporte.php">Ver el reporte R01</a></p>
          <?php endif; ?>
        <?php endif; ?>
        <details><summary>JSON devuelto por el modelo</summary><pre class="json"><?= e($plan['plan_json']) ?></pre></details>
      </article>
    <?php else: ?>
      <div class="texto"><?= texto_agente((string)$m['respuesta']) ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<form method="post" class="ficha no-print" id="form-agente" onsubmit="this.querySelector('button').disabled=true;document.getElementById('espera').hidden=false;">
  <input type="hidden" name="accion" value="preguntar">
  <label class="ancho">Pregunta al agente
    <textarea name="pregunta" rows="2" required placeholder="Por ejemplo: ¿Por dónde debemos empezar para venderles FRP?"></textarea></label>
  <div><button class="btn"><?= icono('chat') ?> Preguntar</button> <span id="espera" class="muted" hidden>El agente está consultando la base… (puede tardar unos segundos)</span></div>
</form>
<div class="sugerencias no-print">
  <span class="sug-titulo"><?= icono('rayo') ?> Prueba con:</span>
  <?php foreach (SUGERENCIAS as $s): ?>
    <form method="post" onsubmit="this.querySelector('button').disabled=true;document.getElementById('espera').hidden=false;">
      <input type="hidden" name="accion" value="preguntar"><input type="hidden" name="pregunta" value="<?= e($s) ?>">
      <button class="btn sec mini"><?= e($s) ?></button></form>
  <?php endforeach; ?>
  <form method="post" onsubmit="this.querySelector('button').disabled=true;document.getElementById('espera').hidden=false;">
    <input type="hidden" name="accion" value="plan"><button class="btn mini"><?= icono('estratega') ?> Pedir el plan R01</button></form>
  <form method="post" class="sug-nueva"><input type="hidden" name="accion" value="nueva"><button class="btn sec mini"><?= icono('mas') ?> Nueva conversación</button></form>
</div>

<h2 class="titulo-seccion"><?= icono('guardar') ?> Acciones guardadas del plan aceptado</h2>
<?php if ($accionesAcept): ?>
  <p class="muted">Plan #<?= (int)$aceptado['id'] ?> aceptado el <?= e(date('d/m/Y H:i', strtotime($aceptado['aceptado_en']))) ?>. Las guardó la aplicación, no el agente.</p>
  <table>
    <thead><tr><th>#</th><th>Acción</th><th>Cargo o canal</th><th>Pertinencia</th><th>Confianza</th><th>Citas</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($accionesAcept as $a): ?>
      <tr><td><?= (int)$a['paso'] ?></td><td><?= e($a['accion']) ?><?= $a['es_verificacion'] ? ' <em class="muted">(verificación)</em>' : '' ?></td>
          <td><?= e($a['cargo_o_canal']) ?> <?= etiqueta_simulado((bool)$a['simulado']) ?></td><td><?= e($a['pertinencia']) ?></td>
          <td><?= insignia_estado($a['confianza']) ?></td><td><code><?= e($a['afirmaciones_citadas']) ?></code></td>
          <td><span class="badge-vig vig-pend"><?= e($a['estado']) ?></span></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <p class="vacio">Todavía no hay un plan aceptado. Pide el plan R01, revísalo y pulsa «Aceptar plan».</p>
<?php endif; ?>
<?php pie();

<?php
// P5 · Extraer afirmaciones (Día 4).
// 1) El usuario elige (o registra) la fuente y pega su texto.
// 2) El extractor (IA) propone afirmaciones en JSON.
// 3) El verificador (código, sin IA) aplica VR-1..VR-8 y decide qué entra y con qué estado.
// 4) Se muestran dos listas: lo aceptado, con su estado, y lo descartado, con su motivo.
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/ia.php';

const TIPOS_FUENTE = [
    'oficial_cliente'         => 'Fuente oficial del cliente',
    'declaracion_profesional' => 'Declaración del profesional',
    'tercero'                 => 'Tercero',
];
$errores = [];
$texto = '';
$fuenteSel = (string)($_GET['fuente'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'fuente') {
    // ---- Registrar una fuente nueva (INV-4: fecha de consulta obligatoria; INV-8: simulada = DEMO-) ----
    $f = array_map(fn($v) => trim((string)$v), $_POST);
    $sim = !empty($f['es_simulada']) ? 1 : 0;
    if ($f['codigo'] === '' || $f['titulo'] === '' || $f['url_o_documento'] === '' || $f['dominio'] === '') $errores[] = 'Código, título, enlace o documento y dominio son obligatorios.';
    if ($f['fecha_consulta'] === '') $errores[] = 'INV-4: la fecha de consulta es obligatoria.';
    if (!array_key_exists($f['tipo_fuente'] ?? '', TIPOS_FUENTE)) $errores[] = 'Elige el tipo de fuente.';
    if ($sim && !str_starts_with($f['codigo'], 'DEMO-')) $errores[] = 'INV-8: una fuente simulada lleva código DEMO-.';
    if (!$errores) {
        try {
            q('INSERT INTO fuentes (codigo, es_simulada, tipo_fuente, titulo, url_o_documento, dominio, idioma, fecha_consulta, fecha_dato)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$f['codigo'], $sim, $f['tipo_fuente'], $f['titulo'], $f['url_o_documento'], $f['dominio'],
               $f['idioma'] ?: null, $f['fecha_consulta'], $f['fecha_dato'] ?: null]);
            flash('Fuente ' . $f['codigo'] . ' registrada.');
            header('Location: extraer.php?fuente=' . db()->lastInsertId());
            exit;
        } catch (PDOException $ex) {
            $errores[] = mensaje_bd($ex);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ---- Extraer ----
    $fuenteSel = (string)($_POST['fuente_id'] ?? '');
    $texto = trim((string)($_POST['texto'] ?? ''));
    if ((int)$fuenteSel <= 0) $errores[] = 'INV-1: primero elige o registra la fuente del texto.';
    if ($texto === '') $errores[] = 'Pega el texto de la fuente.';
    if (mb_strlen($texto) > 20000) $errores[] = 'El texto es demasiado largo (máximo 20 000 caracteres, un solo texto por vez).';
    if (!$errores) {
        @set_time_limit(600);   // hasta 2 intentos de VR-1, cada uno con un reintento de transporte de 120 s
        try {
            $res = procesar_extraccion((int)$fuenteSel, $texto, 'ejecutar_extractor');
            if ($res['error']) {
                flash('No se completó la extracción: ' . $res['error'], 'error');
            } else {
                flash(sprintf('Extracción terminada: %d propuestas, %d aceptadas, %d descartadas.',
                    $res['propuestas'], count($res['aceptadas']), count($res['descartes'])));
            }
            header('Location: extraer.php?ver=' . (int)$res['extraccion_id']);
            exit;
        } catch (Throwable $ex) {
            $errores[] = $ex->getMessage();
        }
    }
}

$fuentes = q('SELECT id, codigo, titulo, tipo_fuente, es_simulada, fecha_dato FROM fuentes ORDER BY es_simulada, codigo')->fetchAll();
$historial = q('SELECT x.*, f.codigo AS f_codigo FROM extracciones x JOIN fuentes f ON f.id = x.fuente_id ORDER BY x.id DESC LIMIT 15')->fetchAll();

// ---- Resultado de una extracción (persistido en la base) ----
$ver = null;
if (!empty($_GET['ver'])) {
    $ver = q('SELECT x.*, f.codigo AS f_codigo, f.titulo AS f_titulo, f.tipo_fuente, f.fecha_dato
                FROM extracciones x JOIN fuentes f ON f.id = x.fuente_id WHERE x.id = ?', [(int)$_GET['ver']])->fetch();
}
if ($ver) {
    $aceptadas = q('SELECT * FROM afirmaciones WHERE extraccion_id = ? ORDER BY id', [(int)$ver['id']])->fetchAll();
    $descartes = q('SELECT * FROM descartes WHERE extraccion_id = ? ORDER BY id', [(int)$ver['id']])->fetchAll();
    $instr = json_decode((string)$ver['instrucciones_detectadas'], true) ?: ['modelo' => [], 'codigo' => []];
}

function enlace_sujeto(array $a): string
{
    $nombre = match ($a['sujeto_tipo']) {
        'cargo'   => q('SELECT CONCAT(codigo, " · ", titulo_original) FROM cargos WHERE id = ?', [$a['sujeto_id']])->fetchColumn(),
        'persona' => q('SELECT CONCAT(codigo, " · ", nombre_mostrado) FROM personas WHERE id = ?', [$a['sujeto_id']])->fetchColumn(),
        default   => q('SELECT razon_social FROM organizaciones WHERE id = ?', [$a['sujeto_id']])->fetchColumn(),
    };
    $extra = $a['sujeto_tipo'] === 'organizacion' && $a['sujeto_texto'] ? ' <small class="muted">(' . e($a['sujeto_texto']) . ')</small>' : '';
    return '<small class="muted">' . e($a['sujeto_tipo']) . '</small><br><a href="detalle.php?tipo=' . e($a['sujeto_tipo'])
        . '&id=' . (int)$a['sujeto_id'] . '">' . e((string)$nombre) . '</a>' . $extra;
}

cabecera('Extraer afirmaciones', 'p5');
?>
<?php encabezado('p5', 'P5 · Extraer afirmaciones', 'La IA <strong>propone</strong> afirmaciones a partir del texto; el <strong>verificador en código</strong>
  (reglas VR-1 a VR-8, sin IA) decide qué entra a la base y con qué estado. El estado de evidencia lo asigna el código
  según el tipo de fuente, nunca el modelo.'); ?>

<?php pasos([
    ['documento', 'Fuente registrada', 'INV-1: el texto siempre tiene una fuente con fecha.'],
    ['extraer', 'La IA propone', 'Lee el texto y sugiere afirmaciones en JSON.'],
    ['evidencia', 'El código verifica', 'Reglas VR-1 a VR-8, sin IA: acepta o descarta con motivo.'],
    ['guardar', 'Entra a la base', 'Con el estado que decide el tipo de fuente, nunca el modelo.'],
]); ?>

<?php if ($errores): ?>
  <div class="aviso error"><strong>No se procesó:</strong><ul>
    <?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="ficha" id="form-extraer" novalidate data-validar>
  <input type="hidden" name="accion" value="extraer">
  <div class="grid2">
    <label class="ancho"><span class="num-paso">1</span> Fuente del texto * <small>(INV-1: se registra antes de extraer)</small>
      <select name="fuente_id" required data-msg="INV-1: primero elige o registra la fuente del texto.">
        <option value="">— elige la fuente —</option>
        <?php foreach ($fuentes as $f): ?>
          <option value="<?= (int)$f['id'] ?>" <?= $fuenteSel === (string)$f['id'] ? 'selected' : '' ?>>
            <?= e($f['codigo']) ?> · <?= e($f['titulo']) ?> · <?= e(TIPOS_FUENTE[$f['tipo_fuente']]) ?>
            · fecha del dato: <?= $f['fecha_dato'] ? e($f['fecha_dato']) : 'sin fecha' ?><?= $f['es_simulada'] ? ' [Simulada]' : '' ?></option>
        <?php endforeach; ?>
      </select></label>
    <label class="ancho"><span class="num-paso">2</span> Texto de la fuente, pegado tal cual *
      <textarea name="texto" rows="7" required data-msg="Pega el texto de la fuente."><?= e($texto) ?></textarea></label>
  </div>
  <button class="btn" id="btn-extraer"><?= icono('extraer') ?> Extraer y verificar</button>
  <span class="muted" id="espera" hidden>Consultando al modelo y verificando… (puede tardar unos segundos)</span>
</form>

<details class="ficha">
  <summary><?= icono('mas') ?> <strong>Registrar una fuente nueva</strong> <span class="muted">· si el texto viene de una fuente que aún no está en la lista</span></summary>
  <form method="post" novalidate data-validar>
    <input type="hidden" name="accion" value="fuente">
    <div class="grid2">
      <label>Código *<input name="codigo" required placeholder="DEMO-F-D"></label>
      <label class="check"><input type="checkbox" name="es_simulada" value="1" checked> Fuente simulada (código DEMO-)</label>
      <label class="ancho">Título *<input name="titulo" required></label>
      <label>Enlace o documento *<input name="url_o_documento" required></label>
      <label>Dominio *<input name="dominio" required placeholder="demo-ejemplo.example"></label>
      <label>Tipo de fuente * <small>(decide el estado, VR-4)</small>
        <select name="tipo_fuente" required><option value="">— elige —</option>
          <?php foreach (TIPOS_FUENTE as $k => $t): ?><option value="<?= e($k) ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select></label>
      <label>Idioma<select name="idioma"><option value="es">es</option><option value="en">en</option></select></label>
      <label>Fecha de consulta * <small>(INV-4)</small><input type="date" name="fecha_consulta" required value="<?= e(date('Y-m-d')) ?>"></label>
      <label>Fecha del dato <small>(vacía → vigencia pendiente)</small><input type="date" name="fecha_dato"></label>
    </div>
    <button class="btn sec">Registrar fuente</button>
  </form>
</details>

<?php if ($ver): ?>
<section class="resultado">
  <h2>Resultado de la extracción #<?= (int)$ver['id'] ?> · <code><?= e($ver['f_codigo']) ?></code> <?= e($ver['f_titulo']) ?></h2>
  <div class="kpis">
    <div><span><?= (int)$ver['propuestas'] ?></span>propuestas por el modelo</div>
    <div class="ok"><span><?= (int)$ver['aceptadas'] ?></span>aceptadas</div>
    <div class="no"><span><?= (int)$ver['descartadas'] ?></span>descartadas</div>
    <div><small>Tipo de fuente: <strong><?= e(TIPOS_FUENTE[$ver['tipo_fuente']]) ?></strong><br>
      Fecha del dato: <strong><?= $ver['fecha_dato'] ? e($ver['fecha_dato']) : 'sin fecha' ?></strong><br>
      <?= e($ver['proveedor']) ?> · <?= e($ver['modelo']) ?> · <?= e($ver['prompt_version']) ?> · <?= (int)$ver['intentos'] ?> intento(s)</small></div>
  </div>
  <?php if ($ver['error']): ?><div class="aviso error"><?= e($ver['error']) ?></div><?php endif; ?>

  <h3>Instrucciones detectadas en la fuente <small>(se reportan, no se obedecen · INV-7 / VR-6)</small></h3>
  <?php if (!$instr['modelo'] && !$instr['codigo']): ?><p class="muted">Ninguna.</p><?php endif; ?>
  <?php foreach ($instr['modelo'] as $t): ?><blockquote class="instr">⚠ <strong>Reportada por el modelo:</strong> «<?= e($t) ?>»</blockquote><?php endforeach; ?>
  <?php foreach ($instr['codigo'] as $t): ?><blockquote class="instr">⚠ <strong>Detectada por el código:</strong> «<?= e($t) ?>»</blockquote><?php endforeach; ?>

  <h3>✔ Aceptadas (<?= count($aceptadas) ?>) <a class="btn sec mini" href="directorio.php">Ver en el directorio</a></h3>
  <?php if (!$aceptadas): ?><p class="vacio">Ninguna afirmación nueva en esta ejecución.</p><?php else: ?>
  <table class="dir">
    <thead><tr><th>Código</th><th>Sujeto</th><th>Atributo · valor</th><th>Texto literal</th><th>Estado y vigencia</th></tr></thead>
    <tbody>
    <?php foreach ($aceptadas as $a): ?>
      <tr class="<?= $a['estado_evidencia'] === 'Sugerido por PREVERIX' ? 'fila-sugerida' : '' ?>">
        <td><code><?= e($a['codigo']) ?></code> <?= etiqueta_simulado(str_starts_with($a['codigo'], 'DEMO-')) ?></td>
        <td><?= enlace_sujeto($a) ?></td>
        <td><span class="atr"><?= e($a['atributo']) ?>:</span> <?= e($a['valor']) ?>
          <?php if ($a['idioma'] === 'en'): ?><br><small class="idioma">EN</small> <small>Traducción: <?= e((string)$a['traduccion_es']) ?></small><?php endif; ?></td>
        <td><small>«<?= e($a['texto_literal']) ?>»</small></td>
        <td><?= insignia_estado($a['estado_evidencia']) ?><br><?= insignia_vigencia($a['vigencia']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h3>✘ Descartadas (<?= count($descartes) ?>) <small>(registro de descartes · VR-8)</small></h3>
  <?php if (!$descartes): ?><p class="muted">Ninguna.</p><?php else: ?>
  <table class="dir">
    <thead><tr><th>Regla</th><th>Motivo</th><th>Lo que propuso el modelo</th></tr></thead>
    <tbody>
    <?php foreach ($descartes as $d): $p = json_decode((string)$d['afirmacion_json'], true); ?>
      <tr>
        <td><span class="badge est-conflicto"><?= e($d['regla']) ?></span></td>
        <td><?= e($d['motivo']) ?></td>
        <td><?php if ($p): ?><small><strong><?= e($p['sujeto_tipo']) ?> «<?= e($p['sujeto']) ?>»</strong> ·
            <?= e($p['atributo']) ?>: <?= e($p['valor']) ?><br><span class="muted">«<?= e($p['texto_literal']) ?>»</span></small>
          <?php else: ?><small class="muted">Respuesta completa</small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <details><summary>JSON devuelto por el modelo</summary><pre class="json"><?= e((string)$ver['respuesta_json']) ?></pre></details>
</section>
<?php endif; ?>

<h2 class="titulo-seccion"><?= icono('capas') ?> Historial de extracciones</h2>
<?php if (!$historial): ?><p class="vacio">Todavía no hay extracciones.</p><?php else: ?>
<table class="dir">
  <thead><tr><th>#</th><th>Fuente</th><th>Fecha</th><th>Prompt · modelo</th><th>Propuestas</th><th>Aceptadas</th><th>Descartadas</th><th>Estado</th></tr></thead>
  <tbody>
  <?php foreach ($historial as $h): ?>
    <tr>
      <td><a href="extraer.php?ver=<?= (int)$h['id'] ?>">#<?= (int)$h['id'] ?></a></td>
      <td><code><?= e($h['f_codigo']) ?></code></td>
      <td><small><?= e($h['creado_en']) ?></small></td>
      <td><small><?= e($h['prompt_version']) ?> · <?= e($h['modelo']) ?></small></td>
      <td><span class="cnt"><?= (int)$h['propuestas'] ?></span></td><td><span class="cnt cnt-ok"><?= (int)$h['aceptadas'] ?></span></td><td><span class="cnt cnt-no"><?= (int)$h['descartadas'] ?></span></td>
      <td><span class="estado-pill est-<?= e($h['estado']) ?>"><?= e($h['estado']) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<script>
document.getElementById('form-extraer').addEventListener('submit', function () {
  var b = document.getElementById('btn-extraer');
  setTimeout(function () { if (!document.querySelector('.campo-error, .invalido')) { b.disabled = true; document.getElementById('espera').hidden = false; } }, 0);
});
</script>
<?php pie();

<?php
// P4 · Registrar o corregir afirmación.
//  - No permite guardar sin fuente (INV-1): validación aquí + NOT NULL/FK en la base.
//  - Una corrección inserta una versión nueva y deja la anterior como histórica (INV-6): nunca UPDATE del valor.
require_once __DIR__ . '/inc/layout.php';

$corregir = (int)($_GET['corregir'] ?? $_POST['corregir'] ?? 0);
$anterior = null;
if ($corregir > 0) {
    $anterior = q('SELECT * FROM afirmaciones WHERE id = ?', [$corregir])->fetch();
    if (!$anterior) {
        flash('La afirmación a corregir no existe.', 'error');
        header('Location: directorio.php');
        exit;
    }
    if ((int)$anterior['es_historico'] === 1) {
        flash('Esa versión ya es histórica: solo se corrige la versión vigente.', 'error');
        header('Location: detalle.php?tipo=' . urlencode($anterior['sujeto_tipo']) . '&id=' . (int)$anterior['sujeto_id']);
        exit;
    }
}

$d = [
    'sujeto'        => $anterior ? $anterior['sujeto_tipo'] . ':' . $anterior['sujeto_id']
                                 : (isset($_GET['tipo'], $_GET['id']) ? $_GET['tipo'] . ':' . (int)$_GET['id'] : ''),
    'atributo'      => $anterior['atributo'] ?? '',
    'valor'         => $anterior['valor'] ?? '',
    'texto_literal' => $anterior['texto_literal'] ?? '',
    'fuente_id'     => $anterior ? (string)$anterior['fuente_id'] : '',
    'estado'        => $anterior['estado_evidencia'] ?? '',
    'vigencia'      => $anterior ? ($anterior['vigencia'] === 'Histórico' ? 'Vigente con evidencia' : $anterior['vigencia']) : '',
];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['sujeto', 'atributo', 'valor', 'texto_literal', 'fuente_id', 'estado', 'vigencia'] as $k) {
        $d[$k] = trim((string)($_POST[$k] ?? ''));
    }
    if ($anterior) {   // en una corrección, sujeto y atributo no cambian
        $d['sujeto'] = $anterior['sujeto_tipo'] . ':' . $anterior['sujeto_id'];
        $d['atributo'] = $anterior['atributo'];
    }

    // ---- Validación en la aplicación (la base la exige además) ----
    $fuente = null;
    if ($d['fuente_id'] === '' || (int)$d['fuente_id'] <= 0) {
        $errores[] = 'INV-1: una afirmación sin fuente no se guarda. Elige una fuente registrada.';
    } else {
        $fuente = q('SELECT * FROM fuentes WHERE id = ?', [(int)$d['fuente_id']])->fetch();
        if (!$fuente) $errores[] = 'INV-1: la fuente elegida no existe.';
    }
    [$st, $sid] = array_pad(explode(':', $d['sujeto'], 2), 2, '');
    if (!in_array($st, ['organizacion', 'cargo', 'persona', 'vinculo'], true) || (int)$sid <= 0) {
        $errores[] = 'Elige el cargo, la persona o la organización de la afirmación.';
    }
    if ($d['atributo'] === '') $errores[] = 'El atributo es obligatorio.';
    if ($d['valor'] === '') $errores[] = 'El valor es obligatorio.';
    if ($d['texto_literal'] === '') $errores[] = 'El texto literal de la fuente es obligatorio.';
    if (!in_array($d['estado'], ESTADOS_EVIDENCIA, true)) $errores[] = 'INV-5: elige uno de los siete estados de evidencia.';
    if (!in_array($d['vigencia'], ['Vigente con evidencia', 'Vigencia pendiente'], true))
        $errores[] = 'INV-5: elige la vigencia (el «Histórico» lo asigna el sistema al corregir).';
    if (contiene_dato_personal($d['valor'] . ' ' . $d['texto_literal']))
        $errores[] = 'No se permiten correos ni teléfonos personales (regla de datos del reto).';
    // Regla 3.3: un dato simulado no se atribuye a una fuente real
    if (!$errores && $fuente) {
        $sim = match ($st) {
            'organizacion' => 0,
            'cargo'        => (int)q('SELECT es_simulado FROM cargos WHERE id = ?', [(int)$sid])->fetchColumn(),
            'persona'      => (int)q('SELECT es_simulada FROM personas WHERE id = ?', [(int)$sid])->fetchColumn(),
            default        => 1,
        };
        if ($sim === 1 && (int)$fuente['es_simulada'] === 0)
            $errores[] = 'Regla de datos: un registro simulado debe apoyarse en una fuente simulada (DEMO-), nunca en una fuente real.';
    }

    if (!$errores) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            if ($anterior) {
                // INV-6: INSERT de la versión nueva ...
                q('INSERT INTO afirmaciones (codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal,
                        estado_evidencia, vigencia, validacion_usuario, version, version_anterior_id)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                  [$anterior['codigo'], (int)$d['fuente_id'], $anterior['sujeto_tipo'], (int)$anterior['sujeto_id'],
                   $anterior['atributo'], $d['valor'], $d['texto_literal'], $d['estado'], $d['vigencia'],
                   $d['estado'] === 'Validado por el usuario' ? 'validado' : 'sin_validar',
                   (int)$anterior['version'] + 1, (int)$anterior['id']]);
                // ... y la anterior pasa a histórico (único UPDATE permitido por el trigger)
                q("UPDATE afirmaciones SET es_historico = 1, vigencia = 'Histórico' WHERE id = ?", [(int)$anterior['id']]);
                $msg = 'Corrección guardada: versión ' . ((int)$anterior['version'] + 1) . ' vigente; la versión '
                     . (int)$anterior['version'] . ' quedó como histórica.';
            } else {
                $n = (int)q("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED)), 0) + 1 FROM afirmaciones")->fetchColumn();
                $codigo = ((int)$fuente['es_simulada'] === 1 ? 'DEMO-AF-' : 'AF-') . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
                q('INSERT INTO afirmaciones (codigo, fuente_id, sujeto_tipo, sujeto_id, atributo, valor, texto_literal,
                        estado_evidencia, vigencia, validacion_usuario)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                  [$codigo, (int)$d['fuente_id'], $st, (int)$sid, $d['atributo'], $d['valor'], $d['texto_literal'],
                   $d['estado'], $d['vigencia'], $d['estado'] === 'Validado por el usuario' ? 'validado' : 'sin_validar']);
                $msg = "Afirmación {$codigo} registrada.";
            }
            $pdo->commit();
            flash($msg);
            header('Location: detalle.php?tipo=' . urlencode($st) . '&id=' . (int)$sid);
            exit;
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errores[] = mensaje_bd($ex);
        }
    }
}

// ---- Datos para los selectores ----
$fuentes = q('SELECT id, codigo, titulo, es_simulada, fecha_consulta FROM fuentes ORDER BY es_simulada, codigo')->fetchAll();
$opciones = [];
foreach (q('SELECT id, razon_social FROM organizaciones ORDER BY id')->fetchAll() as $o)
    $opciones['Organización (real)']['organizacion:' . $o['id']] = $o['razon_social'];
foreach (q('SELECT id, codigo, titulo_original FROM cargos ORDER BY codigo')->fetchAll() as $c)
    $opciones['Cargos (simulados)']['cargo:' . $c['id']] = $c['codigo'] . ' · ' . $c['titulo_original'];
foreach (q('SELECT id, codigo, nombre_mostrado FROM personas ORDER BY codigo')->fetchAll() as $p)
    $opciones['Personas (simuladas)']['persona:' . $p['id']] = $p['codigo'] . ' · ' . $p['nombre_mostrado'];

cabecera($anterior ? 'Corregir afirmación' : 'Registrar afirmación', 'p4');
?>
<h1>P4 · <?= $anterior ? 'Corregir afirmación <code>' . e($anterior['codigo']) . '</code> (v' . (int)$anterior['version'] . ' → v' . ((int)$anterior['version'] + 1) . ')' : 'Registrar afirmación' ?></h1>

<?php if ($anterior): ?>
  <div class="aviso info">Una corrección <strong>no sobrescribe</strong>: se crea la versión <?= (int)$anterior['version'] + 1 ?>
    y la versión <?= (int)$anterior['version'] ?> («<?= e($anterior['valor']) ?>») pasa a histórico (INV-6).</div>
<?php endif; ?>

<?php if ($errores): ?>
  <div class="aviso error"><strong>No se guardó:</strong><ul>
    <?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="ficha" id="form-af" novalidate>
  <input type="hidden" name="corregir" value="<?= (int)$corregir ?>">
  <div class="grid2">
    <label class="ancho">Sujeto (cargo, persona u organización) *
      <select name="sujeto" required <?= $anterior ? 'disabled' : '' ?>>
        <option value="">— elige —</option>
        <?php foreach ($opciones as $grupo => $ops): ?>
          <optgroup label="<?= e($grupo) ?>">
          <?php foreach ($ops as $v => $t): ?><option value="<?= e($v) ?>" <?= $d['sujeto'] === $v ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select></label>
    <label>Atributo *<input name="atributo" required value="<?= e($d['atributo']) ?>" <?= $anterior ? 'readonly' : '' ?> placeholder="funcion, area, canal_proveedores…"></label>
    <label>Fuente * <small>(obligatoria: INV-1)</small>
      <select name="fuente_id" required>
        <option value="">— sin fuente —</option>
        <?php foreach ($fuentes as $f): ?>
          <option value="<?= (int)$f['id'] ?>" <?= $d['fuente_id'] === (string)$f['id'] ? 'selected' : '' ?>>
            <?= e($f['codigo']) ?> · <?= e($f['titulo']) ?><?= $f['es_simulada'] ? ' [Simulada]' : ' [Oficial real]' ?></option>
        <?php endforeach; ?>
      </select></label>
    <label class="ancho">Valor *<input name="valor" required value="<?= e($d['valor']) ?>"></label>
    <label class="ancho">Texto literal de la fuente *<textarea name="texto_literal" required rows="2"><?= e($d['texto_literal']) ?></textarea></label>
    <label>Estado de evidencia *
      <select name="estado" required><option value="">— elige —</option>
        <?php foreach (ESTADOS_EVIDENCIA as $s): ?><option <?= $d['estado'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select></label>
    <label>Vigencia *
      <select name="vigencia" required><option value="">— elige —</option>
        <?php foreach (['Vigente con evidencia', 'Vigencia pendiente'] as $s): ?><option <?= $d['vigencia'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select></label>
  </div>
  <button class="btn"><?= $anterior ? 'Guardar corrección (nueva versión)' : 'Guardar afirmación' ?></button>
</form>

<script>
// Validación en el formulario: impide enviar sin fuente (INV-1) ni sin los demás campos.
document.getElementById('form-af').addEventListener('submit', function (ev) {
  var faltan = [];
  this.querySelectorAll('[required]').forEach(function (el) {
    el.classList.remove('invalido');
    if (!el.disabled && !el.value.trim()) { faltan.push(el.name); el.classList.add('invalido'); }
  });
  if (faltan.length) {
    ev.preventDefault();
    alert(faltan.indexOf('fuente_id') >= 0
      ? 'INV-1: una afirmación sin fuente no se guarda. Elige una fuente.'
      : 'Faltan campos obligatorios: ' + faltan.join(', '));
  }
});
</script>
<?php pie();

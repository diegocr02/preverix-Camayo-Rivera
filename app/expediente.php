<?php
// P1 · Ficha de expediente: crea y edita el expediente del caso.
require_once __DIR__ . '/inc/layout.php';

$OBLIGATORIOS = ['cliente' => 'Cliente', 'pais' => 'País', 'oferta' => 'Oferta', 'objetivo' => 'Objetivo'];
$CAMPOS = ['organizacion_id', 'cliente', 'pais', 'sector', 'oferta', 'relacion_actual', 'area_interes',
           'objetivo', 'ruta', 'idiomas', 'decision_profundidad', 'decision_modo', 'decision_reporte'];

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errores = [];
$datos = array_fill_keys($CAMPOS, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($CAMPOS as $c) {
        $datos[$c] = trim((string)($_POST[$c] ?? ''));
    }
    $id = (int)($_POST['id'] ?? 0);

    // Validación de la aplicación (la base también lo exige con NOT NULL + CHECK)
    foreach ($OBLIGATORIOS as $c => $txt) {
        if ($datos[$c] === '') {
            $errores[] = "El campo «{$txt}» es obligatorio.";
        }
    }
    if ((int)$datos['organizacion_id'] <= 0) {
        $errores[] = 'Elige la organización objetivo.';
    }
    foreach ($datos as $v) {
        if (contiene_dato_personal($v)) {
            $errores[] = 'No se permiten correos ni teléfonos personales (regla de datos del reto).';
            break;
        }
    }

    if (!$errores) {
        $p = $datos;
        foreach (['sector', 'relacion_actual', 'area_interes', 'ruta', 'idiomas'] as $opc) {
            $p[$opc] = $p[$opc] === '' ? null : $p[$opc];
        }
        try {
            $pdo = db();
            $pdo->beginTransaction();
            if ($id > 0) {
                $p['id'] = $id;
                q('UPDATE expedientes SET organizacion_id=:organizacion_id, cliente=:cliente, pais=:pais, sector=:sector,
                     oferta=:oferta, relacion_actual=:relacion_actual, area_interes=:area_interes, objetivo=:objetivo,
                     ruta=:ruta, idiomas=:idiomas, decision_profundidad=:decision_profundidad,
                     decision_modo=:decision_modo, decision_reporte=:decision_reporte, version = version + 1
                   WHERE id=:id', $p);
                $msg = 'Expediente actualizado.';
            } else {
                q('INSERT INTO expedientes (organizacion_id, cliente, pais, sector, oferta, relacion_actual, area_interes,
                     objetivo, ruta, idiomas, decision_profundidad, decision_modo, decision_reporte)
                   VALUES (:organizacion_id, :cliente, :pais, :sector, :oferta, :relacion_actual, :area_interes,
                     :objetivo, :ruta, :idiomas, :decision_profundidad, :decision_modo, :decision_reporte)', $p);
                $id = (int)$pdo->lastInsertId();
                // La matriz 3×3 se crea con el expediente, en la misma transacción
                $ins = $pdo->prepare('INSERT INTO celdas_matriz (expediente_id, familia, nivel, prioridad) VALUES (?, ?, ?, ?)');
                foreach (array_keys(FAMILIAS) as $fa) {
                    foreach (array_keys(NIVELES) as $ni) {
                        $ins->execute([$id, $fa, $ni, 'baja']);
                    }
                }
                $msg = 'Expediente creado con su matriz de 9 celdas.';
            }
            $pdo->commit();
            flash($msg);
            header('Location: expediente.php?id=' . $id);
            exit;
        } catch (PDOException $ex) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $errores[] = mensaje_bd($ex);
        }
    }
} elseif ($id > 0) {
    $fila = q('SELECT * FROM expedientes WHERE id = ?', [$id])->fetch();
    if ($fila) {
        foreach ($CAMPOS as $c) {
            $datos[$c] = (string)$fila[$c];
        }
    } else {
        $id = 0;
    }
}
$nuevo = isset($_GET['nuevo']);
if (!$id && !$nuevo && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $primero = q('SELECT id FROM expedientes ORDER BY id LIMIT 1')->fetchColumn();
    if ($primero) {
        header('Location: expediente.php?id=' . $primero);
        exit;
    }
}

$orgs = q('SELECT id, razon_social, nombre_comercial FROM organizaciones ORDER BY razon_social')->fetchAll();
$lista = q('SELECT id, cliente, pais, version FROM expedientes ORDER BY id')->fetchAll();
$celdas = $id ? q('SELECT * FROM celdas_matriz WHERE expediente_id = ?', [$id])->fetchAll() : [];
$matriz = [];
foreach ($celdas as $c) {
    $matriz[$c['familia']][$c['nivel']] = $c;
}

cabecera('Ficha de expediente', 'p1');
?>
<h1>P1 · Ficha de expediente</h1>

<div class="barra">
  <span>Expedientes:</span>
  <?php foreach ($lista as $x): ?>
    <a class="chip <?= (int)$x['id'] === $id ? 'sel' : '' ?>" href="expediente.php?id=<?= (int)$x['id'] ?>">
      #<?= (int)$x['id'] ?> <?= e($x['cliente']) ?> (v<?= (int)$x['version'] ?>)</a>
  <?php endforeach; ?>
  <a class="btn sec" href="expediente.php?nuevo=1">+ Nuevo expediente</a>
</div>

<?php if ($errores): ?>
  <div class="aviso error"><strong>No se guardó:</strong><ul>
    <?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" class="ficha" novalidate id="form-exp">
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <h2><?= $id ? 'Editar expediente #' . (int)$id : 'Nuevo expediente' ?></h2>
  <div class="grid2">
    <label>Organización objetivo *
      <select name="organizacion_id" required>
        <option value="">— elige —</option>
        <?php foreach ($orgs as $o): ?>
          <option value="<?= (int)$o['id'] ?>" <?= (string)$o['id'] === $datos['organizacion_id'] ? 'selected' : '' ?>>
            <?= e($o['razon_social']) ?> (<?= e($o['nombre_comercial']) ?>)</option>
        <?php endforeach; ?>
      </select></label>
    <label>Cliente *<input name="cliente" required value="<?= e($datos['cliente']) ?>"></label>
    <label>País *<input name="pais" required value="<?= e($datos['pais']) ?>"></label>
    <label>Sector<input name="sector" value="<?= e($datos['sector']) ?>"></label>
    <label class="ancho">Oferta *<input name="oferta" required value="<?= e($datos['oferta']) ?>"></label>
    <label class="ancho">Objetivo *<input name="objetivo" required value="<?= e($datos['objetivo']) ?>"></label>
    <label>Relación actual<input name="relacion_actual" value="<?= e($datos['relacion_actual']) ?>"></label>
    <label>Área de interés<input name="area_interes" value="<?= e($datos['area_interes']) ?>"></label>
    <label>Ruta<input name="ruta" value="<?= e($datos['ruta']) ?>" placeholder="R00 -> R01"></label>
    <label>Idiomas de búsqueda<input name="idiomas" value="<?= e($datos['idiomas']) ?>" placeholder="es,en"></label>
    <label>Decisión: profundidad
      <select name="decision_profundidad">
        <?php foreach (['ampliada_criticas' => 'Ampliada solo en celdas críticas', 'estandar' => 'Estándar'] as $v => $t): ?>
          <option value="<?= e($v) ?>" <?= $datos['decision_profundidad'] === $v ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?></select></label>
    <label>Decisión: modo
      <select name="decision_modo">
        <?php foreach (['desde_cero' => 'Desde cero', 'actualizacion' => 'Actualización'] as $v => $t): ?>
          <option value="<?= e($v) ?>" <?= $datos['decision_modo'] === $v ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?></select></label>
    <label>Decisión: reporte
      <select name="decision_reporte"><option value="html_imprimible">Página HTML imprimible</option></select></label>
  </div>
  <p class="muted">* Obligatorio. La base de datos también rechaza un expediente sin cliente, país, oferta u objetivo.</p>
  <button class="btn"><?= $id ? 'Guardar cambios' : 'Crear expediente' ?></button>
</form>

<?php if ($matriz): ?>
<h2>Matriz de investigación (familia × nivel)</h2>
<table class="matriz">
  <thead><tr><th>Familia</th><?php foreach (NIVELES as $t): ?><th><?= e($t) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach (FAMILIAS as $fk => $ft): ?>
    <tr><th><?= e($ft) ?></th>
    <?php foreach (NIVELES as $nk => $nt): $c = $matriz[$fk][$nk] ?? null; ?>
      <td class="<?= $c && $c['codigo_critico'] ? 'critica' : '' ?> <?= $c && $c['aplicabilidad'] === 'no_aplica' ? 'noaplica' : '' ?>">
        <?php if ($c): ?>
          <?= $c['codigo_critico'] ? '<strong>' . e($c['codigo_critico']) . '</strong> · ' : '' ?>
          <?= $c['aplicabilidad'] === 'aplica' ? 'Aplica · ' . e($c['prioridad']) : 'No aplica · ' . e($c['motivo_no_aplica']) ?>
          <br><small><?= e(str_replace('_', ' ', $c['estado_investigacion'])) ?></small>
        <?php endif; ?>
      </td>
    <?php endforeach; ?></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<script>
// Validación en el formulario (la base de datos la exige además).
document.getElementById('form-exp').addEventListener('submit', function (ev) {
  var faltan = [];
  this.querySelectorAll('[required]').forEach(function (el) {
    el.classList.remove('invalido');
    if (!el.value.trim()) { faltan.push(el.closest('label').firstChild.textContent.trim()); el.classList.add('invalido'); }
  });
  if (faltan.length) { ev.preventDefault(); alert('Faltan campos obligatorios: ' + faltan.join(', ')); }
});
</script>
<?php pie();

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

$datos = array_map(fn($v) => (string)$v, $datos); // NULL de la base → '' para la vista
cabecera('Ficha de expediente', 'p1');
?>
<?php encabezado('p1', 'P1 · Ficha de expediente'); ?>

<form class="p1-selector" method="get" action="expediente.php">
  <label for="sel-exp" class="check"><strong>Expedientes:</strong></label>
  <span class="campo-ico">
    <?= icono('carpeta') ?>
    <select id="sel-exp" name="id" onchange="this.form.submit()">
      <?php foreach ($lista as $x): ?>
        <option value="<?= (int)$x['id'] ?>" <?= (int)$x['id'] === $id ? 'selected' : '' ?>>#<?= (int)$x['id'] ?> <?= e($x['cliente']) ?> (v<?= (int)$x['version'] ?>)</option>
      <?php endforeach; ?>
      <?php if (!$id): ?><option value="" selected>Nuevo expediente</option><?php endif; ?>
    </select>
  </span>
  <noscript><button class="btn sec">Abrir</button></noscript>
  <a class="btn sec" href="expediente.php?nuevo=1"><?= icono('mas') ?> Nuevo expediente</a>
</form>

<?php if ($errores): ?>
  <div class="aviso error"><strong>No se guardó:</strong><ul>
    <?php foreach ($errores as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php
// Tarjeta lateral: datos de la organización elegida, tal como están en la base (sin texto inventado).
$orgSel = null;
foreach ($orgs as $o) {
    if ((string)$o['id'] === (string)$datos['organizacion_id']) $orgSel = $o;
}
$orgDet = $orgSel ? q('SELECT dominio_oficial, alias_es, alias_en FROM organizaciones WHERE id = ?', [(int)$orgSel['id']])->fetch() : null;
$campo = function (string $ico, string $html): string {
    return '<span class="campo-ico">' . icono($ico) . $html . '</span>';
};
?>
<div class="p1-grid">
<form method="post" class="ficha" novalidate id="form-exp" data-validar>
  <input type="hidden" name="id" value="<?= (int)$id ?>">
  <h2><?= icono('registrar') ?> <?= $id ? 'Editar expediente #' . (int)$id : 'Nuevo expediente' ?></h2>
  <div class="grid2">
    <label>Organización objetivo *
      <?php ob_start(); ?>
      <select name="organizacion_id" required data-msg="Elige la organización objetivo.">
        <option value="">— elige —</option>
        <?php foreach ($orgs as $o): ?>
          <option value="<?= (int)$o['id'] ?>" <?= (string)$o['id'] === $datos['organizacion_id'] ? 'selected' : '' ?>>
            <?= e($o['razon_social']) ?> (<?= e($o['nombre_comercial']) ?>)</option>
        <?php endforeach; ?>
      </select><?= $campo('edificio', ob_get_clean()) ?></label>
    <label>Cliente *<?= $campo('personas', '<input name="cliente" required value="' . e($datos['cliente']) . '">') ?></label>
    <label>País *<?= $campo('pais', '<input name="pais" required value="' . e($datos['pais']) . '">') ?></label>
    <label>Sector<?= $campo('sector', '<input name="sector" value="' . e($datos['sector']) . '">') ?></label>
    <label class="ancho">Oferta *<?= $campo('oferta', '<input name="oferta" required value="' . e($datos['oferta']) . '">') ?></label>
    <label class="ancho">Objetivo *<?= $campo('objetivo', '<input name="objetivo" required value="' . e($datos['objetivo']) . '">') ?></label>
    <label>Relación actual<?= $campo('relacion', '<input name="relacion_actual" value="' . e($datos['relacion_actual']) . '">') ?></label>
    <label>Área de interés<?= $campo('interes', '<input name="area_interes" value="' . e($datos['area_interes']) . '">') ?></label>
    <label>Ruta<?= $campo('ruta', '<input name="ruta" value="' . e($datos['ruta']) . '" placeholder="R00 -> R01">') ?></label>
    <label>Idiomas de búsqueda<?= $campo('idioma', '<input name="idiomas" value="' . e($datos['idiomas']) . '" placeholder="es,en">') ?></label>
    <label>Decisión: profundidad
      <?php ob_start(); ?>
      <select name="decision_profundidad">
        <?php foreach (['ampliada_criticas' => 'Ampliada solo en celdas críticas', 'estandar' => 'Estándar'] as $v => $t): ?>
          <option value="<?= e($v) ?>" <?= $datos['decision_profundidad'] === $v ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?></select><?= $campo('capas', ob_get_clean()) ?></label>
    <label>Decisión: modo
      <?php ob_start(); ?>
      <select name="decision_modo">
        <?php foreach (['desde_cero' => 'Desde cero', 'actualizacion' => 'Actualización'] as $v => $t): ?>
          <option value="<?= e($v) ?>" <?= $datos['decision_modo'] === $v ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?></select><?= $campo('rayo', ob_get_clean()) ?></label>
    <label>Decisión: reporte
      <?= $campo('documento', '<select name="decision_reporte"><option value="html_imprimible">Página HTML imprimible</option></select>') ?></label>
  </div>
  <div class="pie-form">
    <p class="muted"><?= icono('info') ?> * Obligatorio. La base de datos también rechaza un expediente sin cliente, país, oferta u objetivo.</p>
    <button class="btn"><?= icono('guardar') ?> <?= $id ? 'Guardar cambios' : 'Crear expediente' ?></button>
  </div>
</form>

<aside class="lateral">
  <?php if ($orgSel): ?>
  <section class="tarjeta-base org-tarjeta">
    <h3><?= e($orgSel['razon_social']) ?></h3>
    <div class="meta"><?= icono('pais') ?> <?= e($datos['pais'] ?: '—') ?><?= $datos['sector'] !== '' ? ' &nbsp;|&nbsp; ' . e($datos['sector']) : '' ?></div>
    <dl>
      <dt>Nombre comercial</dt><dd><?= e($orgSel['nombre_comercial'] ?: '—') ?></dd>
      <?php if ($orgDet): ?>
        <dt>Dominio oficial</dt><dd><code><?= e($orgDet['dominio_oficial']) ?></code></dd>
        <?php if ($orgDet['alias_en']): ?><dt>Alias</dt><dd>ES «<?= e($orgDet['alias_es']) ?>» · EN «<?= e($orgDet['alias_en']) ?>»</dd><?php endif; ?>
      <?php endif; ?>
      <?php if ($datos['oferta'] !== ''): ?><dt>Oferta</dt><dd><?= e($datos['oferta']) ?></dd><?php endif; ?>
    </dl>
  </section>
  <?php endif; ?>
  <section class="tarjeta-base objetivos">
    <h3><?= icono('objetivo') ?> Objetivos del expediente</h3>
    <div class="objetivo"><span class="cod">R00</span><span>Conocer la organización.</span><?= icono('edificio') ?></div>
    <div class="objetivo sig"><span class="cod">R01</span><span>Conseguir mi primera cotización (RFQ por vía oficial).</span><?= icono('documento') ?></div>
    <?php if ($datos['ruta'] !== ''): ?><p class="muted" style="margin:.8rem 0 0">Ruta del expediente: <strong><?= e($datos['ruta']) ?></strong></p><?php endif; ?>
  </section>
</aside>
</div>

<?php if ($matriz): ?>
<h2 class="titulo-seccion"><?= icono('matriz') ?> Matriz de investigación (familia × nivel)</h2>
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

<?php pie();

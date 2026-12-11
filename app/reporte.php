<?php
// P8 · Reporte R01 (Documento 5, §4.5): una sola página imprimible con la ficha, el mapa, los vacíos,
// el plan aceptado con sus citas y la advertencia. Se exporta con Imprimir → Guardar como PDF.
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/auditor.php';

$x = q('SELECT e.*, o.razon_social FROM expedientes e JOIN organizaciones o ON o.id = e.organizacion_id
         WHERE e.es_historico = 0 ORDER BY e.id LIMIT 1')->fetch();
$inf = auditar(db());
$porCelda = [];
foreach ($inf['celdas'] as $c) $porCelda[$c['familia']][$c['nivel']] = $c;
$plan = q("SELECT * FROM planes_r01 WHERE estado = 'aceptado' ORDER BY id DESC LIMIT 1")->fetch();
$acciones = $plan ? q('SELECT * FROM plan_acciones WHERE plan_id = ? ORDER BY paso', [$plan['id']])->fetchAll() : [];
$pj = $plan ? json_decode($plan['plan_json'], true) : null;

/** Detalle de cada afirmación citada: estado, vigencia y fuente. */
function detalle_cita(string $cod): string
{
    $a = q('SELECT a.codigo, a.estado_evidencia, a.vigencia, f.codigo AS fuente FROM afirmaciones a JOIN fuentes f ON f.id = a.fuente_id
             WHERE a.codigo = ? AND a.es_historico = 0 ORDER BY a.version DESC LIMIT 1', [$cod])->fetch();
    if (!$a) return '<code>' . e($cod) . '</code>';
    return '<code>' . e($a['codigo']) . '</code> <small class="muted">' . e($a['estado_evidencia']) . ' · ' . e($a['vigencia']) . ' · fuente ' . e($a['fuente']) . '</small>';
}

cabecera('Reporte R01', 'p8');
?>

<?php encabezado('p8', 'Reporte R01 · «Conseguir mi primera cotización»', 'PREVERIX · Generado el ' . e(date('d/m/Y H:i')) . ' · Los registros con código DEMO- son simulados.'); ?>

<div class="barra no-print">
  <button class="btn" type="button" onclick="window.print()"><?= icono('imprimir') ?> Imprimir / Guardar como PDF</button>
  <span class="muted">En el diálogo de impresión elige «Guardar como PDF». El ejemplo exportado está en <code>docs/reporte-r01.pdf</code>.</span>
</div>

<h2 class="titulo-num"><span>1</span> Ficha del expediente</h2>
<table>
  <tbody>
    <tr><th>Cliente</th><td><?= e($x['cliente']) ?> (<?= e($x['pais']) ?>) · <?= e($x['sector']) ?></td></tr>
    <tr><th>Oferta</th><td><?= e($x['oferta']) ?></td></tr>
    <tr><th>Relación actual</th><td><?= e($x['relacion_actual']) ?></td></tr>
    <tr><th>Ruta</th><td><?= e($x['ruta']) ?></td></tr>
    <tr><th>Objetivo</th><td><?= e($x['objetivo']) ?></td></tr>
  </tbody>
</table>

<h2 class="titulo-num"><span>2</span> Mapa familia × nivel (auditor en código)</h2>
<?php resumen_mapa($inf['celdas'], ESTADOS_CELDA); ?>
<table class="mapa">
  <thead><tr><th>Familia</th><?php foreach (NIVELES as $nt): ?><th><?= e($nt) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach (FAMILIAS as $f => $ft): ?>
    <tr><th><?= e($ft) ?></th>
    <?php foreach (NIVELES as $n => $nt): $c = $porCelda[$f][$n]; ?>
      <td class="cel-<?= e($c['estado']) ?>" style="padding:.4rem"><strong><?= e($c['codigo']) ?></strong><br><?= e($c['estado_texto']) ?><br>
        <small><?= (int)$c['num_cargos'] ?> cargo(s) · <?= (int)$c['num_afirmaciones'] ?> afirm.</small></td>
    <?php endforeach; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<h2 class="titulo-num"><span>3</span> Vacíos <span class="cuenta"><?= count($inf['vacios']) ?></span></h2>
<div class="cierre <?= $inf['vacios'] ? 'con-vacios' : 'sin-vacios' ?>"><strong><?= e($inf['resumen']) ?></strong></div>
<?php if ($inf['vacios']): ?>
  <table>
    <thead><tr><th>Celda</th><th>Motivo</th><th>Tarea correctiva</th></tr></thead>
    <tbody><?php foreach ($inf['vacios'] as $v): ?>
      <tr><td><strong><?= e($v['codigo']) ?></strong><br><small><?= e($v['celda']) ?></small><br><?= insignia_celda($v['estado'], ESTADOS_CELDA) ?></td>
          <td><?= e($v['motivo']) ?></td><td><?= e($v['tarea_correctiva']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table>
<?php endif; ?>

<h2 class="titulo-num"><span>4</span> Plan R01 aceptado</h2>
<?php if (!$plan): ?>
  <p class="muted">Todavía no hay un plan aceptado. Pídelo en P7 · Agente estratega y acéptalo.</p>
<?php else: ?>
  <p class="muted">Plan #<?= (int)$plan['id'] ?> · propuesto por el agente (<?= e($plan['modelo']) ?>, <?= e($plan['prompt_version']) ?>),
     validado en código y aceptado por la persona el <?= e(date('d/m/Y H:i', strtotime($plan['aceptado_en']))) ?>.</p>
  <table>
    <thead><tr><th>#</th><th>Acción</th><th>Cargo o canal</th><th>Pertinencia</th><th>Confianza</th><th>Afirmaciones citadas</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($acciones as $a): ?>
      <tr>
        <td><?= (int)$a['paso'] ?></td>
        <td><?= e($a['accion']) ?><?= $a['es_verificacion'] ? ' <em>(tarea de verificación)</em>' : '' ?></td>
        <td><?= e($a['cargo_o_canal']) ?> <?= etiqueta_simulado((bool)$a['simulado']) ?></td>
        <td><?= e($a['pertinencia']) ?></td>
        <td><?= insignia_estado($a['confianza']) ?></td>
        <td><?php foreach (array_map('trim', explode(',', $a['afirmaciones_citadas'])) as $c): ?><div><?= detalle_cita($c) ?></div><?php endforeach; ?></td>
        <td><?= e($a['estado']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php if ($pj && $pj['vacios_que_limitan_el_plan']): ?>
    <p><strong>Vacíos que limitan el plan:</strong></p>
    <ul><?php foreach ($pj['vacios_que_limitan_el_plan'] as $v): ?><li><?= e($v) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
<?php endif; ?>

<p class="advertencia"><?= e($pj['advertencia'] ?? 'El plan no garantiza una solicitud de cotización.') ?></p>
<?php pie();

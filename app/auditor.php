<?php
// P6 · Auditor y mapa familia × nivel (Día 5, Documento 5 §3 y §3.1).
// El estado de cada celda lo decide el auditor en código (app/inc/auditor.php), nunca la IA.
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/auditor.php';

$simular = isset($_GET['simular']);
$inf = auditar(db(), 1, $simular);
$celdaSel = (int)($_GET['celda'] ?? 0);
$porCelda = [];
foreach ($inf['celdas'] as $c) $porCelda[$c['familia']][$c['nivel']] = $c;
$informes = q('SELECT * FROM informes ORDER BY id DESC LIMIT 10')->fetchAll();

cabecera('Auditor y mapa', 'p6');
?>
<?php encabezado('p6', 'P6 · Auditor de vacíos y mapa familia × nivel', 'El auditor es <strong>código sin IA</strong>: recorre las nueve celdas de la matriz del D0 (sección F),
cuenta las afirmaciones vigentes de los cargos de cada celda y decide su estado con reglas fijas. Nunca declara cobertura total.'); ?>

<?php pasos([
    ['matriz', 'Recorre las 9 celdas', 'Familia × nivel, según la matriz del D0.'],
    ['evidencia', 'Cuenta la evidencia', 'Solo afirmaciones vigentes de los cargos de cada celda.'],
    ['auditor', 'Decide el estado', 'Con reglas fijas en código, sin IA.'],
    ['objetivo', 'Lista los vacíos', 'Cada vacío con su motivo y su tarea correctiva.'],
]); ?>

<div class="barra">
  <a class="btn" href="auditor.php"><?= icono('rayo') ?> Ejecutar el auditor</a>
  <a class="btn sec" href="auditor.php?simular=1"><?= icono('capas') ?> Simular que todas las celdas tienen evidencia</a>
  <a class="btn sec" href="api/auditoria.php" target="_blank"><?= icono('documento') ?> Ver JSON del auditor</a>
</div>

<?php if ($simular): ?>
  <div class="aviso info"><strong>Simulación (prueba A2):</strong> se calcula como si cada celda que aplica tuviera una
  afirmación «Confirmado por el cliente» vigente. No se escribió nada en la base.</div>
<?php endif; ?>

<div class="cierre <?= $inf['vacios'] ? 'con-vacios' : 'sin-vacios' ?>">
  <strong>Resultado del auditor:</strong> <?= e($inf['resumen']) ?>
  <span class="muted">· <?= e(date('d/m/Y H:i', strtotime($inf['generado_en']))) ?></span>
</div>

<h2 class="titulo-seccion"><?= icono('auditor') ?> Mapa familia × nivel</h2>
<?php resumen_mapa($inf['celdas'], ESTADOS_CELDA); ?>
<table class="mapa">
  <thead><tr><th>Familia funcional</th><?php foreach (NIVELES as $n => $nt): ?><th><?= e($nt) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach (FAMILIAS as $f => $ft): ?>
    <tr><th><?= e($ft) ?></th>
    <?php foreach (NIVELES as $n => $nt): $c = $porCelda[$f][$n] ?? null; if (!$c) { echo '<td>—</td>'; continue; } ?>
      <td class="celda cel-<?= e($c['estado']) ?> <?= $c['celda_id'] === $celdaSel ? 'sel' : '' ?>">
        <a href="auditor.php?<?= $simular ? 'simular=1&' : '' ?>celda=<?= (int)$c['celda_id'] ?>#detalle-celda">
          <span class="cod"><?= e($c['codigo']) ?><?= $c['critica'] ? ' · crítica' : '' ?></span>
          <span class="est"><?= e($c['estado_texto']) ?></span>
          <span class="num"><?= (int)$c['num_cargos'] ?> cargo(s) · <?= (int)$c['num_afirmaciones'] ?> afirmación(es)</span>
          <?php if ($c['prioridad']): ?><span class="num">Prioridad <?= e($c['prioridad']) ?></span><?php endif; ?>
        </a>
      </td>
    <?php endforeach; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p class="leyenda">
  <?php foreach (ESTADOS_CELDA as $k => $t): ?><span class="ley cel-<?= e($k) ?>"><?= e($t) ?></span><?php endforeach; ?>
  <span class="muted">· Haz clic en una celda para ver sus cargos con su evidencia.</span>
</p>

<?php if ($celdaSel && ($cs = array_values(array_filter($inf['celdas'], fn($x) => $x['celda_id'] === $celdaSel)))): $cs = $cs[0]; ?>
  <section id="detalle-celda" class="resultado">
    <h2>Celda <?= e($cs['codigo']) ?> · <?= e($cs['familia_texto']) ?> · <?= e($cs['nivel_texto']) ?> · <?= e($cs['estado_texto']) ?></h2>
    <p><strong>Motivo:</strong> <?= e($cs['motivo']) ?></p>
    <?php if ($cs['cargos']): ?>
      <table>
        <thead><tr><th>Cargo</th><th>Título original</th><th>Evidencia (P3)</th></tr></thead>
        <tbody>
        <?php foreach ($cs['cargos'] as $cg):
            $id = (int)q('SELECT id FROM cargos WHERE codigo = ?', [$cg['codigo']])->fetchColumn();
            $ests = q("SELECT estado_evidencia, vigencia, codigo FROM afirmaciones WHERE sujeto_tipo='cargo' AND sujeto_id=? AND es_historico=0 ORDER BY id", [$id])->fetchAll(); ?>
          <tr>
            <td><code><?= e($cg['codigo']) ?></code> <?= etiqueta_simulado($cg['simulado']) ?></td>
            <td><?= e($cg['titulo_original']) ?></td>
            <td>
              <?php foreach ($ests as $a): ?><div><code><?= e($a['codigo']) ?></code> <?= insignia_estado($a['estado_evidencia']) ?> <?= insignia_vigencia($a['vigencia']) ?></div><?php endforeach; ?>
              <?php if (!$ests): ?><em class="muted">Sin afirmaciones sobre el cargo</em><?php endif; ?>
              <a class="btn mini" href="detalle.php?tipo=cargo&id=<?= $id ?>">Abrir en P3</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p class="muted">Sin resultados en esta consulta: no hay cargos registrados en esta celda (no significa que no existan).</p>
    <?php endif; ?>
  </section>
<?php endif; ?>

<h2 class="titulo-seccion"><?= icono('objetivo') ?> Vacíos detectados <span class="cuenta"><?= count($inf['vacios']) ?></span></h2>
<?php if ($inf['vacios']): ?>
  <table>
    <thead><tr><th>Celda</th><th>Estado</th><th>Motivo</th><th>Tarea correctiva</th></tr></thead>
    <tbody>
    <?php foreach ($inf['vacios'] as $v): ?>
      <tr>
        <td><strong><?= e($v['codigo']) ?></strong><br><span class="muted"><?= e($v['celda']) ?></span><br><span class="muted">Prioridad <?= e($v['prioridad'] ?? '—') ?></span></td>
        <td><?= insignia_celda($v['estado'], ESTADOS_CELDA) ?></td>
        <td><?= e($v['motivo']) ?></td>
        <td><?= e($v['tarea_correctiva']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <p><?= e(FRASE_CIERRE) ?></p>
<?php endif; ?>

<h2 class="titulo-seccion"><?= icono('documento') ?> Informes guardados por el flujo de n8n</h2>
<p class="muted">Los guarda <code>app/api/informe.php</code>. El texto es un dato: se muestra tal cual, no se ejecuta ni se envía a ningún modelo.</p>
<?php if ($informes): ?>
  <table>
    <thead><tr><th>#</th><th>Fecha</th><th>Origen</th><th>Vacíos</th><th>Resumen</th></tr></thead>
    <tbody>
    <?php foreach ($informes as $i): ?>
      <tr><td><?= (int)$i['id'] ?></td><td><?= e(date('d/m/Y H:i:s', strtotime($i['creado_en']))) ?></td><td><?= e($i['origen']) ?></td>
          <td><?= $i['vacios'] === null ? '—' : (int)$i['vacios'] ?></td><td class="pre"><?= e($i['texto']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php else: ?>
  <p class="muted">Todavía no hay informes. Ejecuta el flujo <code>n8n/flujo_auditoria.json</code>.</p>
<?php endif; ?>
<?php pie();

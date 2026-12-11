<?php
// P3 · Detalle con evidencia: afirmaciones de un cargo, una persona o la organización, atributo por atributo.
require_once __DIR__ . '/inc/layout.php';

$tipo = in_array($_GET['tipo'] ?? '', ['cargo', 'persona', 'organizacion'], true) ? $_GET['tipo'] : '';
$id = (int)($_GET['id'] ?? 0);
if (!$tipo || $id <= 0) {
    // Sin sujeto elegido: P3 muestra un selector de organización, cargos y personas.
    $org = q('SELECT id, razon_social FROM organizaciones ORDER BY id')->fetchAll();
    $cs = q('SELECT id, codigo, titulo_original, idioma_titulo, es_simulado FROM cargos ORDER BY codigo')->fetchAll();
    $ps = q('SELECT id, codigo, nombre_mostrado, es_simulada FROM personas ORDER BY codigo')->fetchAll();
    cabecera('Detalle con evidencia', 'p3');
    ?>
    <?php encabezado('p3', 'P3 · Detalle con evidencia', 'Elige un cargo, una persona o la organización para ver sus afirmaciones con la fuente, las fechas y el historial de versiones.'); ?>
    <?php pasos([
        ['directorio', 'Elige a quién', 'Una organización, una persona o un cargo.'],
        ['evidencia', 'Mira cada afirmación', 'Con su estado de evidencia y su vigencia.'],
        ['documento', 'Revisa la fuente', 'Texto literal, enlace, fecha del dato y de consulta.'],
        ['capas', 'Sigue el historial', 'Las versiones anteriores se conservan, nunca se borran.'],
    ]); ?>
    <div class="p3-indice">
      <div class="col-sujetos">
        <section class="tarjeta-base lista-sujetos">
          <h2 class="lista-titulo"><?= icono('edificio') ?> Organización <span class="cuenta"><?= count($org) ?></span></h2>
          <?php foreach ($org as $o): ?>
            <a class="fila-sujeto" href="detalle.php?tipo=organizacion&id=<?= (int)$o['id'] ?>">
              <span class="avatar av-org"><?= icono('edificio') ?></span>
              <span class="fs-nombre"><?= e($o['razon_social']) ?></span>
              <span class="fs-meta"><span class="real">Real</span></span>
              <span class="fs-ir" aria-hidden="true">›</span></a>
          <?php endforeach; ?>
        </section>
        <section class="tarjeta-base lista-sujetos">
          <h2 class="lista-titulo"><?= icono('personas') ?> Personas <span class="cuenta"><?= count($ps) ?></span></h2>
          <?php foreach ($ps as $p): ?>
            <a class="fila-sujeto" href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>">
              <span class="avatar av-persona"><?= e(iniciales($p['nombre_mostrado'])) ?></span>
              <span class="fs-nombre"><?= e($p['nombre_mostrado']) ?></span>
              <span class="fs-meta"><code><?= e($p['codigo']) ?></code> <?= etiqueta_simulado((bool)$p['es_simulada']) ?></span>
              <span class="fs-ir" aria-hidden="true">›</span></a>
          <?php endforeach; ?>
        </section>
      </div>
      <section class="tarjeta-base lista-sujetos">
        <h2 class="lista-titulo"><?= icono('carpeta') ?> Cargos <span class="cuenta"><?= count($cs) ?></span></h2>
        <?php foreach ($cs as $c): ?>
          <a class="fila-sujeto" href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>">
            <span class="avatar av-cargo"><?= e(strtoupper($c['idioma_titulo'])) ?></span>
            <span class="fs-nombre"><?= e($c['titulo_original']) ?></span>
            <span class="fs-meta"><code><?= e($c['codigo']) ?></code> <?= etiqueta_simulado((bool)$c['es_simulado']) ?></span>
            <span class="fs-ir" aria-hidden="true">›</span></a>
        <?php endforeach; ?>
      </section>
    </div>
    <?php
    pie();
    exit;
}

$sujeto = null;
$relacion = [];
if ($tipo === 'cargo') {
    $sujeto = q('SELECT * FROM cargos WHERE id = ?', [$id])->fetch();
    $relacion = q('SELECT p.id, p.codigo, p.nombre_mostrado FROM vinculos v JOIN personas p ON p.id = v.persona_id
                    WHERE v.cargo_id = ?', [$id])->fetchAll();
} elseif ($tipo === 'persona') {
    $sujeto = q('SELECT * FROM personas WHERE id = ?', [$id])->fetch();
    $relacion = q('SELECT v.codigo AS vinculo, v.fecha_inicio, c.id, c.codigo, c.titulo_original, c.titulo_traduccion
                     FROM vinculos v LEFT JOIN cargos c ON c.id = v.cargo_id WHERE v.persona_id = ?', [$id])->fetchAll();
} else {
    $sujeto = q('SELECT * FROM organizaciones WHERE id = ?', [$id])->fetch();
}
if (!$sujeto) {
    flash('El registro solicitado no existe.', 'error');
    header('Location: directorio.php');
    exit;
}

// Todas las versiones, con su fuente. Se agrupan por código (una cadena de versiones por afirmación).
$filas = q('SELECT a.*, f.codigo AS f_codigo, f.titulo AS f_titulo, f.url_o_documento, f.dominio, f.es_simulada AS f_sim,
                   f.fecha_consulta, f.fecha_dato
              FROM afirmaciones a JOIN fuentes f ON f.id = a.fuente_id
             WHERE a.sujeto_tipo = ? AND a.sujeto_id = ?
             ORDER BY a.atributo, a.codigo, a.version DESC', [$tipo, $id])->fetchAll();
$cadenas = [];
foreach ($filas as $r) {
    $cadenas[$r['codigo']][] = $r;   // [0] es la versión más reciente
}

function bloque_fuente(array $a): string
{
    return '<div class="fuente">'
        . '<div><span class="lbl">Fuente</span> <code>' . e($a['f_codigo']) . '</code> '
        . '<a href="' . e($a['url_o_documento']) . '" target="_blank" rel="noopener noreferrer">' . e($a['f_titulo']) . ' ↗</a> '
        . etiqueta_simulado((bool)$a['f_sim']) . '</div>'
        . '<div class="fechas"><span><span class="lbl">Fecha del dato</span> ' . fecha($a['fecha_dato'], 'sin fecha visible') . '</span>'
        . '<span><span class="lbl">Fecha de consulta</span> ' . fecha($a['fecha_consulta']) . '</span></div>'
        . '</div>';
}

cabecera('Detalle con evidencia', 'p3');
?>
<?php encabezado('p3', 'P3 · Detalle con evidencia'); ?>
<p class="volver"><a href="directorio.php">← Directorio</a></p>

<section class="sujeto">
<?php if ($tipo === 'cargo'): ?>
  <div class="tipo">Cargo <code><?= e($sujeto['codigo']) ?></code> <?= etiqueta_simulado((bool)$sujeto['es_simulado']) ?></div>
  <div class="grid2 campos">
    <div><span class="lbl">Título original (tal como aparece en la fuente)</span>
      <div class="valor-grande"><?= e($sujeto['titulo_original']) ?></div></div>
    <div><span class="lbl">Idioma del título</span>
      <div class="valor-grande"><?= $sujeto['idioma_titulo'] === 'en' ? 'Inglés (en)' : 'Español (es)' ?></div></div>
    <div><span class="lbl">Traducción</span>
      <div class="valor-grande"><?= $sujeto['titulo_traduccion'] !== null ? e($sujeto['titulo_traduccion']) : '<em class="muted">— no requiere / sin traducción</em>' ?></div></div>
    <div><span class="lbl">Familia · nivel</span>
      <div><?= e(FAMILIAS[$sujeto['familia_principal']]) ?> · <?= e(NIVELES[$sujeto['nivel']]) ?>
        <?= $sujeto['familia_secundaria'] ? '<br><small>secundaria: ' . e(FAMILIAS[$sujeto['familia_secundaria']]) . '</small>' : '' ?></div></div>
  </div>
  <div><span class="lbl">Titular</span>
    <?php if (!$relacion): ?><span class="hueco">Sin titular</span>
    <?php else: foreach ($relacion as $p): ?>
      <a href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>"><?= e($p['nombre_mostrado']) ?></a> <code><?= e($p['codigo']) ?></code> <?= etiqueta_simulado(true) ?>
    <?php endforeach; endif; ?></div>
<?php elseif ($tipo === 'persona'): ?>
  <div class="tipo">Persona <code><?= e($sujeto['codigo']) ?></code> <?= etiqueta_simulado((bool)$sujeto['es_simulada']) ?></div>
  <div class="valor-grande"><?= e($sujeto['nombre_mostrado']) ?></div>
  <div><span class="lbl">Cargo (vía vínculo)</span>
    <?php foreach ($relacion as $v): ?>
      <?php if (!$v['id']): ?><span class="hueco">Sin cargo conocido</span> <small class="muted">(vínculo <?= e($v['vinculo']) ?>)</small>
      <?php else: ?><a href="detalle.php?tipo=cargo&id=<?= (int)$v['id'] ?>"><?= e($v['titulo_original']) ?></a>
        <small class="muted">(vínculo <?= e($v['vinculo']) ?><?= $v['fecha_inicio'] ? ', desde ' . fecha($v['fecha_inicio']) : '' ?>)</small><?php endif; ?>
    <?php endforeach; ?></div>
<?php else: ?>
  <div class="tipo">Organización <span class="real">Real · fuentes oficiales</span></div>
  <div class="valor-grande"><?= e($sujeto['razon_social']) ?></div>
  <div>Nombre comercial: <?= e($sujeto['nombre_comercial']) ?> · alias ES «<?= e($sujeto['alias_es']) ?>» · alias EN «<?= e($sujeto['alias_en']) ?>» · dominio <code><?= e($sujeto['dominio_oficial']) ?></code></div>
<?php endif; ?>
  <p><a class="btn" href="afirmacion.php?tipo=<?= e($tipo) ?>&id=<?= (int)$id ?>">+ Registrar afirmación</a></p>
</section>

<h2>Afirmaciones (<?= count($cadenas) ?>)</h2>
<?php if (!$cadenas): ?><p class="vacio">Sin resultados en esta consulta.</p><?php endif; ?>
<?php foreach ($cadenas as $codigo => $versiones): $a = $versiones[0]; ?>
  <article class="tarjeta<?= $a['estado_evidencia'] === 'Sugerido por PREVERIX' ? ' sugerido' : '' ?>">
    <header>
      <span class="atr"><?= e($a['atributo']) ?></span>
      <code><?= e($codigo) ?></code> · versión <?= (int)$a['version'] ?>
      <?= $a['es_historico'] ? '<span class="badge-vig vig-hist">Histórica</span>' : '<span class="vigente-tag">versión vigente</span>' ?>
      <a class="btn mini" href="afirmacion.php?corregir=<?= (int)$a['id'] ?>">Corregir</a>
    </header>
    <?php if ($a['sujeto_texto'] && $tipo === 'organizacion'): ?><div class="traduccion">Sobre: <?= e($a['sujeto_texto']) ?></div><?php endif; ?>
    <?php if ($a['idioma'] !== null && ($a['idioma'] === 'en' || $a['atributo'] === 'titulo')): ?>
      <div class="grid2 campos">
        <div><span class="lbl">Valor original (tal como aparece en la fuente)</span><div class="valor"><?= e($a['valor']) ?></div></div>
        <div><span class="lbl">Idioma</span><div><?= $a['idioma'] === 'en' ? 'Inglés (en)' : 'Español (es)' ?></div></div>
        <div class="ancho"><span class="lbl">Traducción</span><div><?= $a['traduccion_es'] !== null ? e($a['traduccion_es']) : '<em class="muted">— no requiere</em>' ?></div></div>
      </div>
    <?php else: ?>
      <div class="valor"><?= e($a['valor']) ?></div>
    <?php endif; ?>
    <blockquote>«<?= e($a['texto_literal']) ?>»</blockquote>
    <div><?= insignia_estado($a['estado_evidencia']) ?> <?= insignia_vigencia($a['vigencia']) ?>
      <?= $a['validacion_usuario'] === 'validado' ? '<span class="badge-vig">Validación del usuario registrada aparte</span>' : '' ?></div>
    <?= bloque_fuente($a) ?>

    <?php if (count($versiones) > 1): ?>
      <details open class="historial"><summary>Historial de versiones (<?= count($versiones) ?>)</summary>
        <table>
          <thead><tr><th>Versión</th><th>Valor</th><th>Estado</th><th>Vigencia</th><th>Fuente</th><th>Registrada</th></tr></thead>
          <tbody>
          <?php foreach ($versiones as $v): ?>
            <tr class="<?= $v['es_historico'] ? 'hist' : 'actual' ?>">
              <td>v<?= (int)$v['version'] ?> <?= $v['es_historico'] ? '(histórica)' : '(vigente)' ?></td>
              <td><?= e($v['valor']) ?></td>
              <td><?= insignia_estado($v['estado_evidencia']) ?></td>
              <td><?= insignia_vigencia($v['vigencia']) ?></td>
              <td><code><?= e($v['f_codigo']) ?></code></td>
              <td><?= e($v['creado_en']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </details>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php pie();

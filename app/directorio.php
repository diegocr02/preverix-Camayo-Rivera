<?php
// P2 · Directorio: cargos y personas, con filtros por familia, nivel, estado de evidencia y vigencia.
require_once __DIR__ . '/inc/layout.php';

$f = [
    'familia'  => array_key_exists($_GET['familia'] ?? '', FAMILIAS) ? $_GET['familia'] : '',
    'nivel'    => array_key_exists($_GET['nivel'] ?? '', NIVELES) ? $_GET['nivel'] : '',
    'estado'   => in_array($_GET['estado'] ?? '', ESTADOS_EVIDENCIA, true) ? $_GET['estado'] : '',
    'vigencia' => in_array($_GET['vigencia'] ?? '', VIGENCIAS, true) ? $_GET['vigencia'] : '',
    'huecos'   => !empty($_GET['huecos']) ? 1 : 0,
];

// --- Cargos (con sus titulares a través de vínculos) ---
$cargos = q(
    "SELECT c.*,
            (SELECT GROUP_CONCAT(CONCAT(p.id, '|', p.codigo, '|', p.nombre_mostrado) SEPARATOR ';;')
               FROM vinculos v JOIN personas p ON p.id = v.persona_id WHERE v.cargo_id = c.id) AS titulares
       FROM cargos c
      WHERE (:fam = '' OR c.familia_principal = :fam2 OR c.familia_secundaria = :fam3)
        AND (:niv = '' OR c.nivel = :niv2)
        AND (:est = '' OR EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id
                                    AND a.es_historico = 0 AND a.estado_evidencia = :est2))
        AND (:vig = '' OR EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'cargo' AND a.sujeto_id = c.id
                                    AND a.es_historico = 0 AND a.vigencia = :vig2))
        AND (:hue = 0 OR NOT EXISTS (SELECT 1 FROM vinculos v WHERE v.cargo_id = c.id))
      ORDER BY FIELD(c.familia_principal, 'compras_bienes', 'procura_proyectos', 'usuario_tecnico'),
               FIELD(c.nivel, 'gerencia', 'jefatura', 'profesional'), c.codigo",
    ['fam' => $f['familia'], 'fam2' => $f['familia'], 'fam3' => $f['familia'],
     'niv' => $f['nivel'], 'niv2' => $f['nivel'], 'est' => $f['estado'], 'est2' => $f['estado'],
     'vig' => $f['vigencia'], 'vig2' => $f['vigencia'], 'hue' => $f['huecos']]
)->fetchAll();

// --- Personas (el cargo se obtiene del vínculo; puede no existir: INV-3) ---
$personas = q(
    "SELECT p.*, c.id AS cargo_id, c.codigo AS cargo_codigo, c.titulo_original, c.familia_principal, c.nivel
       FROM personas p
       LEFT JOIN vinculos v ON v.persona_id = p.id
       LEFT JOIN cargos c ON c.id = v.cargo_id
      WHERE (:fam = '' OR c.familia_principal = :fam2)
        AND (:niv = '' OR c.nivel = :niv2)
        AND (:est = '' OR EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = p.id
                                    AND a.es_historico = 0 AND a.estado_evidencia = :est2))
        AND (:vig = '' OR EXISTS (SELECT 1 FROM afirmaciones a WHERE a.sujeto_tipo = 'persona' AND a.sujeto_id = p.id
                                    AND a.es_historico = 0 AND a.vigencia = :vig2))
        AND (:hue = 0 OR v.cargo_id IS NULL)
      ORDER BY p.codigo",
    ['fam' => $f['familia'], 'fam2' => $f['familia'], 'niv' => $f['nivel'], 'niv2' => $f['nivel'],
     'est' => $f['estado'], 'est2' => $f['estado'], 'vig' => $f['vigencia'], 'vig2' => $f['vigencia'],
     'hue' => $f['huecos']]
)->fetchAll();

// --- Afirmaciones vigentes (no históricas) de cargos y personas ---
$afs = [];
foreach (q("SELECT id, codigo, sujeto_tipo, sujeto_id, atributo, valor, estado_evidencia, vigencia
              FROM afirmaciones WHERE es_historico = 0 AND sujeto_tipo IN ('cargo','persona')
             ORDER BY codigo")->fetchAll() as $a) {
    if ($f['estado'] !== '' && $a['estado_evidencia'] !== $f['estado']) continue;
    if ($f['vigencia'] !== '' && $a['vigencia'] !== $f['vigencia']) continue;
    $afs[$a['sujeto_tipo']][(int)$a['sujeto_id']][] = $a;
}

$org = q('SELECT o.*, (SELECT COUNT(*) FROM afirmaciones a WHERE a.sujeto_tipo = "organizacion"
                         AND a.sujeto_id = o.id AND a.es_historico = 0) AS n
            FROM organizaciones o ORDER BY o.id LIMIT 1')->fetch();

function lista_afirmaciones(array $lista): string
{
    if (!$lista) return '<em class="muted">Sin afirmaciones con este filtro</em>';
    $h = '<ul class="afs">';
    foreach ($lista as $a) {
        $sug = $a['estado_evidencia'] === 'Sugerido por PREVERIX' ? ' sugerido' : '';
        $h .= '<li class="af' . $sug . '"><span class="atr">' . e($a['atributo']) . ':</span> '
            . '<span class="val">' . e($a['valor']) . '</span><br>'
            . insignia_estado($a['estado_evidencia']) . ' ' . insignia_vigencia($a['vigencia']) . '</li>';
    }
    return $h . '</ul>';
}

cabecera('Directorio', 'p2');
?>
<?php encabezado('p2', 'P2 · Directorio'); ?>

<?php if ($org): ?>
<div class="org">
  <div><strong><?= e($org['razon_social']) ?></strong> · <?= e($org['nombre_comercial']) ?>
    · alias ES «<?= e($org['alias_es']) ?>» · alias EN «<?= e($org['alias_en']) ?>»
    · dominio oficial <code><?= e($org['dominio_oficial']) ?></code> <span class="real">Real · fuentes oficiales</span></div>
  <a class="btn sec" href="detalle.php?tipo=organizacion&id=<?= (int)$org['id'] ?>">Ver <?= (int)$org['n'] ?> afirmaciones con evidencia</a>
</div>
<?php endif; ?>

<form class="filtros" method="get">
  <label>Familia<select name="familia"><option value="">Todas</option>
    <?php foreach (FAMILIAS as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['familia'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select></label>
  <label>Nivel<select name="nivel"><option value="">Todos</option>
    <?php foreach (NIVELES as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['nivel'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select></label>
  <label>Estado de evidencia<select name="estado"><option value="">Todos</option>
    <?php foreach (ESTADOS_EVIDENCIA as $t): ?><option <?= $f['estado'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select></label>
  <label>Vigencia<select name="vigencia"><option value="">Todas</option>
    <?php foreach (VIGENCIAS as $t): ?><option <?= $f['vigencia'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select></label>
  <label class="check"><input type="checkbox" name="huecos" value="1" <?= $f['huecos'] ? 'checked' : '' ?>>
    Solo cargos sin titular y personas sin cargo</label>
  <button class="btn">Filtrar</button> <a href="directorio.php" class="btn sec">Limpiar</a>
</form>

<div class="leyenda">
  Leyenda: <?php foreach (ESTADOS_EVIDENCIA as $s) echo insignia_estado($s) . ' '; ?>
</div>

<h2>Cargos <small>(<?= count($cargos) ?>)</small></h2>
<?php if (!$cargos): ?><p class="vacio">Sin resultados en esta consulta.</p><?php else: ?>
<table class="dir">
  <thead><tr><th>Cargo</th><th>Familia · nivel</th><th>Titular</th><th>Datos con estado y vigencia</th></tr></thead>
  <tbody>
  <?php foreach ($cargos as $c): ?>
    <tr>
      <td><a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>"><strong><?= e($c['titulo_original']) ?></strong></a>
        <small class="idioma"><?= e(strtoupper($c['idioma_titulo'])) ?></small>
        <?php if ($c['titulo_traduccion']): ?><br><small class="muted">Traducción: <?= e($c['titulo_traduccion']) ?></small><?php endif; ?>
        <br><code><?= e($c['codigo']) ?></code> <?= etiqueta_simulado((bool)$c['es_simulado']) ?></td>
      <td><?= e(FAMILIAS[$c['familia_principal']]) ?>
        <?php if ($c['familia_secundaria']): ?><br><small class="muted">secundaria: <?= e(FAMILIAS[$c['familia_secundaria']]) ?></small><?php endif; ?>
        <br><small><?= e(NIVELES[$c['nivel']]) ?></small></td>
      <td><?php if (!$c['titulares']): ?><span class="hueco">Sin titular</span>
        <?php else: foreach (explode(';;', $c['titulares']) as $t): [$pid, $pcod, $pnom] = explode('|', $t, 3); ?>
          <a href="detalle.php?tipo=persona&id=<?= (int)$pid ?>"><?= e($pnom) ?></a> <code><?= e($pcod) ?></code> <?= etiqueta_simulado(true) ?><br>
        <?php endforeach; endif; ?></td>
      <td><?= lista_afirmaciones($afs['cargo'][(int)$c['id']] ?? []) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<h2>Personas <small>(<?= count($personas) ?>)</small></h2>
<?php if (!$personas): ?><p class="vacio">Sin resultados en esta consulta.</p><?php else: ?>
<table class="dir">
  <thead><tr><th>Persona</th><th>Cargo (vía vínculo)</th><th>Datos con estado y vigencia</th></tr></thead>
  <tbody>
  <?php foreach ($personas as $p): ?>
    <tr>
      <td><a href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>"><strong><?= e($p['nombre_mostrado']) ?></strong></a>
        <br><code><?= e($p['codigo']) ?></code> <?= etiqueta_simulado((bool)$p['es_simulada']) ?></td>
      <td><?php if (!$p['cargo_id']): ?><span class="hueco">Sin cargo conocido</span>
        <?php else: ?><a href="detalle.php?tipo=cargo&id=<?= (int)$p['cargo_id'] ?>"><?= e($p['titulo_original']) ?></a>
          <br><small class="muted"><?= e(FAMILIAS[$p['familia_principal']]) ?> · <?= e(NIVELES[$p['nivel']]) ?></small><?php endif; ?></td>
      <td><?= lista_afirmaciones($afs['persona'][(int)$p['id']] ?? []) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<?php pie();

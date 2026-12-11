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

/** La mejor evidencia de un sujeto: decide el color de su tarjeta y la insignia principal. */
function mejor_estado(array $lista): ?string
{
    $orden = ['Confirmado por el cliente', 'Corroborado por fuentes independientes', 'Declarado por el profesional',
              'Validado por el usuario', 'Reportado por tercero', 'Pendiente o en conflicto', 'Sugerido por PREVERIX'];
    $estados = array_column($lista, 'estado_evidencia');
    foreach ($orden as $o) if (in_array($o, $estados, true)) return $o;
    return null;
}

cabecera('Directorio', 'p2');
?>
<?php encabezado('p2', 'P2 · Directorio'); ?>

<form class="filtros filtros-fila" method="get">
  <select name="familia" aria-label="Familia"><option value="">Todas las familias</option>
    <?php foreach (FAMILIAS as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['familia'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <select name="nivel" aria-label="Nivel"><option value="">Todos los niveles</option>
    <?php foreach (NIVELES as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['nivel'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <select name="estado" aria-label="Estado de evidencia"><option value="">Toda evidencia</option>
    <?php foreach (ESTADOS_EVIDENCIA as $t): ?><option <?= $f['estado'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <select name="vigencia" aria-label="Vigencia"><option value="">Toda vigencia</option>
    <?php foreach (VIGENCIAS as $t): ?><option <?= $f['vigencia'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <label class="check chip-check"><input type="checkbox" name="huecos" value="1" <?= $f['huecos'] ? 'checked' : '' ?>> Solo sin titular / sin cargo</label>
  <button class="btn"><?= icono('filtro') ?> Filtrar</button> <a href="directorio.php" class="btn sec">Limpiar</a>
</form>

<div class="leyenda">
  <?php foreach (ESTADOS_EVIDENCIA as $s) echo insignia_estado($s) . ' '; ?> <span class="simulado">Simulado</span>
</div>

<?php if ($org): ?>
<h2 class="titulo-seccion"><?= icono('edificio') ?> Organización</h2>
<div class="tarjetas">
  <article class="tarjeta-sujeto ts-org est-borde-confirmado">
    <h3><a href="detalle.php?tipo=organizacion&id=<?= (int)$org['id'] ?>"><?= e($org['razon_social']) ?></a></h3>
    <span class="real">Real · fuente oficial</span>
    <p class="ts-meta"><?= e($org['nombre_comercial']) ?> · <code><?= e($org['dominio_oficial']) ?></code></p>
    <p class="ts-meta">Alias ES «<?= e($org['alias_es']) ?>» · EN «<?= e($org['alias_en']) ?>»</p>
    <div class="ts-pie"><?= insignia_estado('Confirmado por el cliente') ?>
      <a href="detalle.php?tipo=organizacion&id=<?= (int)$org['id'] ?>">Ver <?= (int)$org['n'] ?> afirmaciones ›</a></div>
  </article>
</div>
<?php endif; ?>

<h2 class="titulo-seccion"><?= icono('carpeta') ?> Cargos <span class="cuenta"><?= count($cargos) ?></span></h2>
<?php if (!$cargos): ?><p class="vacio">Sin resultados en esta consulta.</p><?php else: ?>
<div class="tarjetas">
  <?php foreach ($cargos as $c): $lista = $afs['cargo'][(int)$c['id']] ?? []; $mejor = mejor_estado($lista); ?>
  <article class="tarjeta-sujeto <?= $mejor ? 'est-borde-' . e(substr(clase_estado($mejor), 4)) : 'est-borde-ninguno' ?>">
    <h3><a href="detalle.php?tipo=cargo&id=<?= (int)$c['id'] ?>"><?= e($c['titulo_original']) ?></a>
      <small class="idioma"><?= e(strtoupper($c['idioma_titulo'])) ?></small></h3>
    <?php if ($c['titulo_traduccion']): ?><p class="ts-meta">Traducción: <?= e($c['titulo_traduccion']) ?></p><?php endif; ?>
    <p class="ts-meta"><?= e(FAMILIAS[$c['familia_principal']]) ?> · <?= e(NIVELES[$c['nivel']]) ?>
      <?php if ($c['familia_secundaria']): ?><br>secundaria: <?= e(FAMILIAS[$c['familia_secundaria']]) ?><?php endif; ?></p>
    <p class="ts-titular"><?= icono('personas') ?>
      <?php if (!$c['titulares']): ?><span class="hueco">Sin titular</span>
      <?php else: foreach (explode(';;', $c['titulares']) as $t): [$pid, $pcod, $pnom] = explode('|', $t, 3); ?>
        <a href="detalle.php?tipo=persona&id=<?= (int)$pid ?>"><?= e($pnom) ?></a>
      <?php endforeach; endif; ?></p>
    <p class="ts-ids"><code><?= e($c['codigo']) ?></code> <?= etiqueta_simulado((bool)$c['es_simulado']) ?></p>
    <div class="ts-pie">
      <?= $mejor ? insignia_estado($mejor) : '<span class="hueco">Sin afirmaciones</span>' ?>
      <?php if ($lista): ?>
      <details class="ts-mas"><summary>Ver <?= count($lista) ?> dato(s)</summary><?= lista_afirmaciones($lista) ?></details>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<h2 class="titulo-seccion"><?= icono('personas') ?> Personas <span class="cuenta"><?= count($personas) ?></span></h2>
<?php if (!$personas): ?><p class="vacio">Sin resultados en esta consulta.</p><?php else: ?>
<div class="tarjetas">
  <?php foreach ($personas as $p): $lista = $afs['persona'][(int)$p['id']] ?? []; $mejor = mejor_estado($lista); ?>
  <article class="tarjeta-sujeto <?= $mejor ? 'est-borde-' . e(substr(clase_estado($mejor), 4)) : 'est-borde-ninguno' ?>">
    <div class="ts-persona"><span class="avatar av-persona"><?= e(iniciales($p['nombre_mostrado'])) ?></span>
      <h3><a href="detalle.php?tipo=persona&id=<?= (int)$p['id'] ?>"><?= e($p['nombre_mostrado']) ?></a></h3></div>
    <p class="ts-titular"><?= icono('carpeta') ?>
      <?php if (!$p['cargo_id']): ?><span class="hueco">Sin cargo conocido</span>
      <?php else: ?><a href="detalle.php?tipo=cargo&id=<?= (int)$p['cargo_id'] ?>"><?= e($p['titulo_original']) ?></a><?php endif; ?></p>
    <?php if ($p['cargo_id']): ?><p class="ts-meta"><?= e(FAMILIAS[$p['familia_principal']]) ?> · <?= e(NIVELES[$p['nivel']]) ?></p><?php endif; ?>
    <p class="ts-ids"><code><?= e($p['codigo']) ?></code> <?= etiqueta_simulado((bool)$p['es_simulada']) ?></p>
    <div class="ts-pie">
      <?= $mejor ? insignia_estado($mejor) : '<span class="hueco">Sin afirmaciones</span>' ?>
      <?php if ($lista): ?>
      <details class="ts-mas"><summary>Ver <?= count($lista) ?> dato(s)</summary><?= lista_afirmaciones($lista) ?></details>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php pie();

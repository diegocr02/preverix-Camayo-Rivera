<?php
require_once __DIR__ . '/util.php';
require_once __DIR__ . '/iconos.php';
require_once __DIR__ . '/componentes.php';

/** Pantallas del PMV: clave => [archivo, texto del menú, icono, subtítulo del encabezado, ilustración en assets/img]. */
const PANTALLAS = [
    'p1' => ['expediente.php', 'P1 · Ficha', 'carpeta', 'Define la organización, la oferta y los objetivos del análisis.', 'banner-mina'],
    'p2' => ['directorio.php', 'P2 · Directorio', 'directorio', 'Cargos y personas con el estado y la vigencia de cada dato.', 'banner-mina'],
    'p3' => ['detalle.php', 'P3 · Evidencia', 'evidencia', 'Cada afirmación con su fuente, sus fechas y su historial de versiones.', 'banner-mina'],
    'p4' => ['afirmacion.php', 'P4 · Registrar', 'registrar', 'Registra o corrige una afirmación; la fuente es obligatoria.', 'banner-mina'],
    'p5' => ['extraer.php', 'P5 · Extraer IA', 'extraer', 'La IA propone afirmaciones; el verificador en código decide qué entra.', 'banner-mina'],
    'p6' => ['auditor.php', 'P6 · Mapa y vacíos', 'auditor', 'Vacíos de la matriz familia × nivel, decididos por código sin IA.', 'banner-mina'],
    'p7' => ['agente.php', 'P7 · Plan con IA', 'estratega', 'El agente consulta la base y propone el plan R01; tú decides.', 'banner-mina'],
    'p8' => ['reporte.php', 'P8 · Reporte', 'reporte', 'Resumen imprimible del expediente, el mapa, los vacíos y el plan.', 'banner-mina'],
];

/** Grupos del menú lateral, en el orden en que se usa la aplicación. */
const GRUPOS_MENU = [
    'El caso'      => ['p1', 'p2', 'p3', 'p4'],
    'Inteligencia' => ['p5', 'p6', 'p7'],
    'Resultado'    => ['p8'],
];

function cabecera(string $titulo, string $activa): void
{
    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · PREVERIX</title>
<link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body class="pag-<?= e($activa) ?>">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<div class="app">
<aside class="sidebar" id="barra">
  <div class="sb-cabeza">
    <a class="marca" href="expediente.php" title="Inicio · Ficha del expediente">
      <span class="marca-logo"><img src="assets/img/logo.svg" alt="" width="52" height="36"></span>
      <span class="marca-txt"><strong>PREVERIX</strong><span class="lema">Mejor prever que corregir</span></span>
    </a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu" aria-label="Abrir el menú">
      <span></span><span></span><span></span>
    </button>
  </div>
  <nav id="menu" aria-label="Pantallas">
    <?php foreach (GRUPOS_MENU as $grupo => $claves): ?>
      <p class="sb-grupo"><?= e($grupo) ?></p>
      <?php foreach ($claves as $k): [$url, $txt, $ico] = PANTALLAS[$k]; [$cod, $nombre] = explode(' · ', $txt, 2); ?>
        <a href="<?= e($url) ?>" class="<?= $k === $activa ? 'activa' : '' ?>"<?= $k === $activa ? ' aria-current="page"' : '' ?>>
          <?= icono($ico, 'ico ico-nav') ?><span class="sb-nombre"><?= e($nombre) ?></span><span class="sb-cod"><?= e($cod) ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sb-pie">
    <span class="sb-org"><?= icono('edificio') ?> Minera Las Bambas</span>
    <span class="sb-ver">PMV v1.0 · datos DEMO</span>
  </div>
</aside>
<div class="contenido">
<main id="contenido">
<?php
    $f = flash();
    if ($f) {
        echo '<div class="aviso ' . e($f[0]) . '">' . e($f[1]) . '</div>';
    }
}

/**
 * Encabezado de pantalla: icono en un recuadro, título, subtítulo y paisaje decorativo.
 * $titulo puede traer HTML ya escapado (por ejemplo un <code>); $subtitulo vacío usa el de PANTALLAS.
 */
function encabezado(string $pantalla, string $titulo, string $subtitulo = ''): void
{
    [, , $ico, $sub, $ilus] = PANTALLAS[$pantalla];
    ?>
<section class="encabezado">
  <img class="enc-ilustra" src="assets/img/<?= e($ilus) ?>.svg" alt="" width="940" height="190">
  <div class="enc-icono"><?= icono($ico, 'ico ico-xl') ?></div>
  <div class="enc-texto">
    <h1><?= $titulo ?></h1>
    <p><?= $subtitulo !== '' ? $subtitulo : e($sub) ?></p>
  </div>
</section>
<?php
}

function pie(): void
{
    ?></main>
<footer class="pie">
  <div class="pie-interior">
    <div class="pie-col pie-marca-col">
      <div class="pie-marca"><img src="assets/img/logo.svg" alt="" width="40" height="28"><strong>PREVERIX</strong><span class="pie-version">PMV v1.0</span></div>
      <p>Inteligencia comercial con evidencia: cada dato lleva su fuente, su fecha y su estado.</p>
    </div>
    <div class="pie-col">
      <p class="pie-titulo">Principios</p>
      <ul class="pie-principios">
        <li><?= icono('estratega') ?> El agente consulta y propone.</li>
        <li><?= icono('personas') ?> La persona revisa y confirma.</li>
        <li><?= icono('guardar') ?> El código valida y escribe.</li>
      </ul>
    </div>
  </div>
  <div class="pie-base">Los registros con código <code>DEMO-</code> son simulados · Reto PREVERIX 2026</div>
</footer>
</div>
</div>
<script src="assets/js/validacion.js"></script>
<script src="assets/js/interfaz.js"></script>
</body>
</html><?php
}

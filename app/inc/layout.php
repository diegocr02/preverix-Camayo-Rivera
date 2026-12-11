<?php
require_once __DIR__ . '/util.php';
require_once __DIR__ . '/iconos.php';

/** Pantallas del PMV: clave => [archivo, texto del menú, icono, subtítulo del encabezado]. */
const PANTALLAS = [
    'p1' => ['expediente.php', 'P1 · Expediente', 'carpeta', 'Define la organización, la oferta y los objetivos del análisis.'],
    'p2' => ['directorio.php', 'P2 · Directorio', 'directorio', 'Cargos y personas con el estado y la vigencia de cada dato.'],
    'p3' => ['detalle.php', 'P3 · Evidencia', 'evidencia', 'Cada afirmación con su fuente, sus fechas y su historial de versiones.'],
    'p4' => ['afirmacion.php', 'P4 · Registrar', 'registrar', 'Registra o corrige una afirmación; la fuente es obligatoria.'],
    'p5' => ['extraer.php', 'P5 · Extraer', 'extraer', 'La IA propone afirmaciones; el verificador en código decide qué entra.'],
    'p6' => ['auditor.php', 'P6 · Auditor y mapa', 'auditor', 'Vacíos de la matriz familia × nivel, decididos por código sin IA.'],
    'p7' => ['agente.php', 'P7 · Estratega', 'estratega', 'El agente consulta la base y propone el plan R01; tú decides.'],
    'p8' => ['reporte.php', 'P8 · Reporte R01', 'reporte', 'Resumen imprimible del expediente, el mapa, los vacíos y el plan.'],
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
<body>
<header class="top">
  <a class="marca" href="expediente.php">
    <img src="assets/img/logo.svg" alt="" width="44" height="28">
    <strong>PREVERIX</strong><span class="lema">Mejor prever que corregir</span>
  </a>
  <nav aria-label="Pantallas">
    <?php foreach (PANTALLAS as $k => [$url, $txt]): ?>
      <a href="<?= e($url) ?>" class="<?= $k === $activa ? 'activa' : '' ?>"<?= $k === $activa ? ' aria-current="page"' : '' ?>><?= e($txt) ?></a>
    <?php endforeach; ?>
  </nav>
</header>
<main>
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
    [, , $ico, $sub] = PANTALLAS[$pantalla];
    ?>
<section class="encabezado">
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
<script src="assets/js/validacion.js"></script>
<footer>PMV PREVERIX v1.0 · El agente consulta y propone, la persona confirma, el código escribe · Los registros con código DEMO- son simulados.</footer>
</body>
</html><?php
}

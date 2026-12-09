<?php
require_once __DIR__ . '/util.php';

function cabecera(string $titulo, string $activa): void
{
    $nav = [
        'p1' => ['expediente.php', 'P1 · Expediente'],
        'p2' => ['directorio.php', 'P2 · Directorio'],
        'p3' => ['detalle.php', 'P3 · Detalle con evidencia'],
        'p4' => ['afirmacion.php', 'P4 · Registrar afirmación'],
        'p5' => ['extraer.php', 'P5 · Extraer afirmaciones'],
        'p6' => ['auditor.php', 'P6 · Auditor y mapa'],
        'p7' => ['agente.php', 'P7 · Agente estratega'],
        'p8' => ['reporte.php', 'P8 · Reporte R01'],
    ];
    ?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · PREVERIX</title>
<link rel="stylesheet" href="css/estilo.css">
</head>
<body>
<header class="top">
  <div class="marca"><strong>PREVERIX</strong> <span>«Mejor prever que corregir»</span></div>
  <nav>
    <?php foreach ($nav as $k => [$url, $txt]): ?>
      <a href="<?= e($url) ?>" class="<?= $k === $activa ? 'activa' : '' ?>"><?= e($txt) ?></a>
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

function pie(): void
{
    ?></main>
<script src="js/validacion.js"></script>
<footer>PMV PREVERIX · Día 5 · Agentes y orquestación: el agente consulta y propone, la persona confirma, el código escribe · Los registros con código DEMO- son simulados.</footer>
</body>
</html><?php
}

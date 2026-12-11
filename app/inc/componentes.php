<?php
// PREVERIX · piezas visuales reutilizables (solo presentación: no leen ni escriben la base).
require_once __DIR__ . '/util.php';
require_once __DIR__ . '/iconos.php';

/**
 * Franja «cómo funciona»: pasos numerados con icono.
 * $pasos = [[icono, título, texto], ...]. El texto puede traer HTML ya escapado.
 */
function pasos(array $pasos, string $titulo = 'Cómo funciona'): void
{
    echo '<section class="pasos" aria-label="' . e($titulo) . '"><p class="pasos-titulo">' . e($titulo) . '</p><ol>';
    foreach ($pasos as $i => [$ico, $tit, $txt]) {
        echo '<li><span class="paso-num">' . ($i + 1) . '</span>' . icono($ico, 'ico paso-ico')
           . '<div><strong>' . e($tit) . '</strong><span>' . $txt . '</span></div></li>';
    }
    echo '</ol></section>';
}

/**
 * Tarjetas de conteo por estado de celda (P6 y P8). $celdas viene de auditar().
 * Cada tarjeta lleva el color del estado, igual que el mapa.
 */
function resumen_mapa(array $celdas, array $nombres): void
{
    $n = array_fill_keys(array_keys($nombres), 0);
    foreach ($celdas as $c) $n[$c['estado']] = ($n[$c['estado']] ?? 0) + 1;
    echo '<div class="resumen-mapa">';
    foreach (['con_evidencia_cliente', 'evidencia_parcial', 'solo_sugerida', 'sin_evidencia', 'no_aplica'] as $k) {
        echo '<div class="rm cel-' . e($k) . '"><span class="rm-num">' . (int)$n[$k] . '</span><span class="rm-txt">'
           . e($nombres[$k]) . '</span></div>';
    }
    echo '</div>';
}

/** Iniciales para el avatar de una persona o un cargo («Alfa Ficticio Demo» → «AF»). */
function iniciales(string $nombre): string
{
    $partes = preg_split('/\s+/u', trim($nombre)) ?: [];
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) $ini .= mb_strtoupper(mb_substr($p, 0, 1));
    return $ini !== '' ? $ini : '?';
}

/** Insignia con el color de un estado de celda (para la tabla de vacíos). */
function insignia_celda(string $texto, array $nombres): string
{
    $k = array_search($texto, $nombres, true);
    return '<span class="ley cel-' . e($k === false ? 'no_aplica' : $k) . '">' . e($texto) . '</span>';
}

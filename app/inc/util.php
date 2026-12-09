<?php
require_once __DIR__ . '/db.php';
date_default_timezone_set('America/Lima');   // hora del Perú (el php.ini de XAMPP trae Europe/Berlin)

const ESTADOS_EVIDENCIA = [
    'Confirmado por el cliente',
    'Declarado por el profesional',
    'Corroborado por fuentes independientes',
    'Reportado por tercero',
    'Sugerido por PREVERIX',
    'Pendiente o en conflicto',
    'Validado por el usuario',
];
const VIGENCIAS = ['Vigente con evidencia', 'Vigencia pendiente', 'Histórico'];
const FAMILIAS = [
    'compras_bienes'    => 'Compras de bienes',
    'procura_proyectos' => 'Procura de proyectos',
    'usuario_tecnico'   => 'Usuario técnico (mantenimiento)',
];
const NIVELES = [
    'gerencia'    => 'Gerencia',
    'jefatura'    => 'Jefatura / superintendencia',
    'profesional' => 'Profesional',
];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Clase CSS a partir del estado de evidencia. */
function clase_estado(string $estado): string
{
    $mapa = [
        'Confirmado por el cliente'              => 'est-confirmado',
        'Declarado por el profesional'           => 'est-declarado',
        'Corroborado por fuentes independientes' => 'est-corroborado',
        'Reportado por tercero'                  => 'est-tercero',
        'Sugerido por PREVERIX'                  => 'est-sugerido',
        'Pendiente o en conflicto'               => 'est-conflicto',
        'Validado por el usuario'                => 'est-validado',
    ];
    return $mapa[$estado] ?? '';
}

/** Insignia de estado de evidencia. Lo «Sugerido» se marca como inferencia, no como hecho (INV-5). */
function insignia_estado(string $estado): string
{
    $txt = $estado === 'Sugerido por PREVERIX' ? '≈ ' . $estado . ' · no es un hecho' : $estado;
    return '<span class="badge ' . clase_estado($estado) . '">' . e($txt) . '</span>';
}

function insignia_vigencia(string $v): string
{
    $c = ['Vigente con evidencia' => 'vig-ok', 'Vigencia pendiente' => 'vig-pend', 'Histórico' => 'vig-hist'][$v] ?? '';
    return '<span class="badge-vig ' . $c . '">' . e($v) . '</span>';
}

function etiqueta_simulado(bool $sim): string
{
    return $sim ? '<span class="simulado" title="Registro simulado (código DEMO-)">Simulado</span>' : '';
}

function fecha(?string $f, string $vacio = '—'): string
{
    return $f ? e(date('d/m/Y', strtotime($f))) : '<em class="muted">' . e($vacio) . '</em>';
}

/** INV-8 / R-07: bloquea correos y teléfonos personales en textos libres. */
function contiene_dato_personal(string $t): bool
{
    return (bool)preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/u', $t)
        || (bool)preg_match('/\+?\d[\d\s-]{6,}\d/u', $t);
}

/** Traduce los SIGNAL de los triggers y los errores de restricción a un mensaje legible. */
function mensaje_bd(PDOException $ex): string
{
    $m = $ex->errorInfo[2] ?? $ex->getMessage();
    return 'La base de datos rechazó la operación: ' . $m;
}

function flash(?string $msg = null, string $tipo = 'ok'): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if ($msg !== null) {
        $_SESSION['flash'] = [$tipo, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

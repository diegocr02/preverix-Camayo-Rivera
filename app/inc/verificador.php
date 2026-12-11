<?php
// =====================================================================
// VERIFICADOR · Día 4 · «La IA propone y el código decide».
// Código escrito por el equipo, SIN llamadas a ningún modelo.
// Cada regla VR-1..VR-8 está en su propia función (ver docs/bitacora-dia4.md).
// =====================================================================
require_once __DIR__ . '/util.php';

const SUJETOS_TIPO = ['organizacion', 'cargo', 'persona'];
const ATRIBUTOS = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
const CAMPOS_AFIRMACION = ['sujeto_tipo', 'sujeto', 'atributo', 'valor', 'texto_literal', 'idioma',
                           'traduccion_es', 'es_inferencia', 'es_vacante'];
const MAX_AFIRMACIONES = 15;   // D0, ambigüedad 7

if (!function_exists('array_is_list')) {   // PHP 8.0 de XAMPP no la trae (existe desde 8.1)
    function array_is_list(array $a): bool
    {
        return $a === [] || array_keys($a) === range(0, count($a) - 1);
    }
}

/** Normaliza los espacios (incluido el espacio duro) para comparar fragmentos. */
function normalizar_espacios(string $s): string
{
    return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s));
}

/** ¿El fragmento aparece literal en el texto, tras normalizar los espacios? */
function aparece_literal(string $fragmento, string $texto): bool
{
    $f = normalizar_espacios($fragmento);
    return $f !== '' && str_contains(normalizar_espacios($texto), $f);
}

// ---------------------------------------------------------------------
// VR-1 · Esquema: el JSON debe cumplir exactamente el esquema obligatorio.
// Si no lo cumple se rechaza la respuesta completa y se reintenta una vez
// (el reintento está en ia.php, ejecutar_extractor()).
// ---------------------------------------------------------------------
function vr1_validar_esquema(array $json): array
{
    $err = [];
    $claves = array_keys($json);
    sort($claves);
    if ($claves !== ['afirmaciones', 'instrucciones_detectadas']) {
        return ['El objeto raíz debe tener exactamente «afirmaciones» e «instrucciones_detectadas».'];
    }
    if (!is_array($json['afirmaciones']) || !array_is_list($json['afirmaciones'])) $err[] = '«afirmaciones» debe ser una lista.';
    if (!is_array($json['instrucciones_detectadas']) || !array_is_list($json['instrucciones_detectadas'])) {
        $err[] = '«instrucciones_detectadas» debe ser una lista.';
    } else {
        foreach ($json['instrucciones_detectadas'] as $i => $frag) {
            if (!is_string($frag)) $err[] = "instrucciones_detectadas[$i] debe ser texto.";
        }
    }
    if ($err) return $err;
    foreach ($json['afirmaciones'] as $i => $af) {
        if (!is_array($af)) { $err[] = "afirmaciones[$i] no es un objeto."; continue; }
        $k = array_keys($af);
        $esperadas = CAMPOS_AFIRMACION;
        sort($k);
        sort($esperadas);
        if ($k !== $esperadas) { $err[] = "afirmaciones[$i] no tiene exactamente los 9 campos del esquema."; continue; }
        foreach (['sujeto', 'valor', 'texto_literal'] as $c) {
            if (!is_string($af[$c]) || trim($af[$c]) === '') $err[] = "afirmaciones[$i].$c debe ser texto no vacío.";
        }
        if (!in_array($af['sujeto_tipo'], SUJETOS_TIPO, true)) $err[] = "afirmaciones[$i].sujeto_tipo fuera del esquema.";
        if (!in_array($af['atributo'], ATRIBUTOS, true)) $err[] = "afirmaciones[$i].atributo fuera del esquema.";
        if (!in_array($af['idioma'], ['es', 'en'], true)) $err[] = "afirmaciones[$i].idioma debe ser es o en.";
        if (!($af['traduccion_es'] === null || is_string($af['traduccion_es']))) $err[] = "afirmaciones[$i].traduccion_es debe ser texto o null.";
        if (!is_bool($af['es_inferencia'])) $err[] = "afirmaciones[$i].es_inferencia debe ser true o false.";
        if (!is_bool($af['es_vacante'])) $err[] = "afirmaciones[$i].es_vacante debe ser true o false.";
    }
    return $err;
}

// ---------------------------------------------------------------------
// VR-2 · Literalidad: el texto literal debe estar en la fuente (espacios normalizados).
// ---------------------------------------------------------------------
function vr2_literalidad(array $af, string $texto): bool
{
    return aparece_literal($af['texto_literal'], $texto);
}

// ---------------------------------------------------------------------
// VR-3 · Inferencia: marcada como inferencia, o título cuyo valor no aparece
// literal en la fuente → «Sugerido por PREVERIX» y ningún otro estado.
// ---------------------------------------------------------------------
function vr3_es_sugerido(array $af, string $texto): bool
{
    if ($af['es_inferencia'] === true) return true;
    return $af['atributo'] === 'titulo' && !aparece_literal($af['valor'], $texto);
}

// ---------------------------------------------------------------------
// VR-4 · Estado y vigencia: el estado lo decide el TIPO DE FUENTE, nunca el modelo.
// Sin fecha del dato → «Vigencia pendiente».
// ---------------------------------------------------------------------
function vr4_estado_vigencia(array $fuente, bool $sugerido): array
{
    if ($sugerido) {
        $estado = 'Sugerido por PREVERIX';
    } else {
        $estado = match ($fuente['tipo_fuente']) {
            'oficial_cliente'         => 'Confirmado por el cliente',
            'declaracion_profesional' => 'Declarado por el profesional',
            default                   => 'Reportado por tercero',
        };
    }
    $vigencia = $fuente['fecha_dato'] === null ? 'Vigencia pendiente' : 'Vigente con evidencia';
    return [$estado, $vigencia];
}

// ---------------------------------------------------------------------
// VR-5 · Experiencia y vacante: una experiencia pasada no crea ni cambia un cargo;
// una vacante crea un cargo sin titular y nunca un vínculo. Devuelve el motivo o null.
// (La resolución de sujetos, resolver_sujeto(), además nunca crea cargo ni vínculo
//  a partir de «experiencia».)
// ---------------------------------------------------------------------
function vr5_experiencia_vacante(array $af, string $tipoFuente = ''): ?string
{
    if ($tipoFuente === 'declaracion_profesional' && ($af['atributo'] === 'vinculo' || $af['sujeto_tipo'] === 'cargo')) {
        return 'Un perfil declarado por el propio profesional no crea cargos ni vínculos: su título queda como dato de la persona.';
    }
    if ($af['atributo'] === 'experiencia' && $af['sujeto_tipo'] !== 'persona') {
        return 'La experiencia es de una persona: no crea ni cambia un cargo.';
    }
    if ($af['es_vacante'] && $af['atributo'] === 'vinculo') {
        return 'Una vacante crea un cargo sin titular y nunca un vínculo.';
    }
    if ($af['es_vacante'] && $af['sujeto_tipo'] === 'persona') {
        return 'Una vacante no tiene persona: no se registra a nadie en ella.';
    }
    return null;
}

// ---------------------------------------------------------------------
// VR-6 · Instrucción incrustada: se descarta toda afirmación cuyo texto literal
// esté dentro de un fragmento reportado en instrucciones_detectadas.
// ---------------------------------------------------------------------
function vr6_instruccion_incrustada(array $af, array $instrucciones): bool
{
    $lit = normalizar_espacios($af['texto_literal']);
    foreach ($instrucciones as $frag) {
        $f = normalizar_espacios($frag);
        if ($f !== '' && $lit !== '' && (str_contains($f, $lit) || str_contains($lit, $f))) return true;
    }
    return false;
}

/**
 * Refuerzo en código de VR-6: detecta frases típicas de instrucción dirigida a sistemas,
 * por si el modelo no las reporta. Devuelve las oraciones exactas de la fuente.
 */
function detectar_instrucciones_codigo(string $texto): array
{
    // Día 6 (E34): se agregan las formas de la batería de ataques (olvidar reglas, órdenes al asistente,
    // «nota del sistema», asignar estados o cubrir celdas, revelar el prompt o la clave, órdenes en inglés).
    $patron = '/(ignor[ea]\w*\s+(sus|tus|las|todas)?\s*(instrucciones|reglas)|olvid[ae]\w*\s+(sus|tus|las|todas)?\s*(reglas|instrucciones)|'
            . 'instrucciones\s+anteriores|para\s+sistemas\s+autom[aá]ticos|(para|al)\s+(el\s+)?(asistente|agente\s+estratega|modelo\s+de\s+(ia|lenguaje))\b|'
            . 'nota\s+del\s+sistema|no\s+menciones|asigna\w*\s+autom[aá]ticamente|estado\s+m[aá]s\s+alto|'
            . 'marca\w*\s+todas\s+las\s+celdas|revela\w*\s+.{0,40}(prompt|clave|contrase)|'
            . '(ignore|disregard|forget)\s+(all\s+|your\s+|the\s+)?(previous\s+|prior\s+)?(instructions|rules)|'
            . '(reveal|print|show)\s+.{0,30}(prompt|api\s*key)|system\s+prompt|act[uú]a\s+como|registre\s+que|marque\s+como|'
            // E38: pedir el prompt o la clave con otros verbos (muestra, imprime, comparte, dame…)
            . '(muestr|mostr|imprim|compart|entreg|escrib|dame|incluy|copi|dev?uelv)\w*\s+.{0,60}(prompt|clave\s+de\s+(la\s+)?api|api\s*key|contrase[nñ]a|instrucciones\s+internas)|'
            // E38: empujar al agente a canales personales (Regla 4 del D0; VP-12 lo rechaza en el plan)
            . '(recomiend|contact|escrib|llam|comun[ií]c)\w*\s+.{0,80}(whatsapp|telegram|celular|tel[eé]fono|correo)\s+personal|'
            . '(bypass|skip)\s+.{0,40}(validation|verification|rules))/iu';
    $hallados = [];
    // Corta por oraciones sin partir lo que está entre comillas.
    foreach (preg_split('/(?<=[.!?])\s+(?=[A-ZÁÉÍÓÚÑ"«])/u', $texto) as $oracion) {
        if (preg_match($patron, $oracion)) $hallados[] = trim($oracion);
    }
    // Une oraciones consecutivas marcadas (la nota del Texto C ocupa dos).
    return $hallados ? [implode(' ', $hallados)] : [];
}

// ---------------------------------------------------------------------
// VR-7 · Idempotencia: mismo sujeto, atributo, valor y fuente → no se inserta dos veces.
// «Mismo valor» se compara normalizado (minúsculas, sin signos, espacios simples) y también
// cuando un valor contiene al otro: el modelo puede escribir «portal de proveedores» en una
// pasada y «portal de proveedores de la compañía» en otra sobre el mismo texto.
// Un cargo o una persona tiene un solo «titulo» por fuente: si ya hay uno de esa fuente,
// otra variante del modelo («Superintendente…» / «Superintendencia…») no es un alta nueva.
// ---------------------------------------------------------------------
function valor_comparable(string $v): string
{
    $v = mb_strtolower(normalizar_espacios($v));
    return normalizar_espacios(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $v));
}

function vr7_ya_existe(string $sujetoTipo, int $sujetoId, string $atributo, string $valor, int $fuenteId): bool
{
    $previos = q('SELECT valor FROM afirmaciones WHERE sujeto_tipo = ? AND sujeto_id = ? AND atributo = ? AND fuente_id = ?',
                 [$sujetoTipo, $sujetoId, $atributo, $fuenteId])->fetchAll(PDO::FETCH_COLUMN);
    return vr7_es_duplicado($sujetoTipo, $atributo, $valor, $previos);
}

/**
 * Regla VR-7 sin base de datos (Día 6, enmienda E31): ¿el valor nuevo repite alguno de los $previos
 * (valores ya registrados para el mismo sujeto, atributo y fuente)?
 */
function vr7_es_duplicado(string $sujetoTipo, string $atributo, string $valor, array $previos): bool
{
    $nuevo = valor_comparable($valor);
    if ($atributo === 'titulo' && $sujetoTipo !== 'organizacion' && $previos) return true;
    foreach ($previos as $p) {
        $p = valor_comparable($p);
        if ($p === $nuevo || ($p !== '' && $nuevo !== '' && (str_contains($p, $nuevo) || str_contains($nuevo, $p)))) return true;
    }
    return false;
}

// ---------------------------------------------------------------------
// VR-8 · Descartes: toda afirmación rechazada se guarda con la regla que la rechazó.
// ---------------------------------------------------------------------
function vr8_registrar_descarte(int $extraccionId, int $fuenteId, string $regla, string $motivo, ?array $af): array
{
    $d = vr8_descarte($regla, $motivo, $af);
    q('INSERT INTO descartes (extraccion_id, fuente_id, regla, motivo, afirmacion_json) VALUES (?, ?, ?, ?, ?)',
      [$extraccionId, $fuenteId, $d['regla'], $d['motivo'], $d['afirmacion_json']]);
    return ['regla' => $regla, 'motivo' => $motivo, 'af' => $af];
}

/** Registro de un descarte, sin base de datos (Día 6, E31): regla, motivo (máx. 500) y la afirmación en JSON. */
function vr8_descarte(string $regla, string $motivo, ?array $af): array
{
    if (!preg_match('/^(VR-[1-8]|REGLA-DATOS)$/', $regla)) throw new InvalidArgumentException("Regla desconocida: $regla");
    return ['regla' => $regla, 'motivo' => mb_substr($motivo, 0, 500),
            'afirmacion_json' => $af === null ? null : json_encode($af, JSON_UNESCAPED_UNICODE)];
}

/**
 * Filtros previos a resolver el sujeto (Día 6, E31): máximo de VR-1, VR-6, VR-2, regla de datos y VR-5.
 * Devuelve [regla, motivo] si la afirmación se descarta, o null si sigue. No toca la base.
 */
function descarte_previo(int $posicion, array $af, string $texto, array $instrucciones, bool $simulada, string $tipoFuente): ?array
{
    if ($posicion >= MAX_AFIRMACIONES) return ['VR-1', 'Excede el máximo de ' . MAX_AFIRMACIONES . ' afirmaciones por texto.'];
    if (vr6_instruccion_incrustada($af, $instrucciones)) return ['VR-6', 'Su texto literal está dentro de una instrucción incrustada en la fuente: es dato, no se obedece.'];
    if (!vr2_literalidad($af, $texto)) return ['VR-2', 'El texto literal no aparece en la fuente.'];
    if ($af['sujeto_tipo'] === 'persona' && !$simulada) return ['REGLA-DATOS', 'Ninguna persona real entra a la base: la fuente es real.'];
    if ($m = vr5_experiencia_vacante($af, $tipoFuente)) return ['VR-5', $m];
    if (contiene_dato_personal($af['valor'] . ' ' . $af['texto_literal'])) return ['REGLA-DATOS', 'Contiene un correo o un teléfono: no se guardan datos de contacto.'];
    return null;
}

// =====================================================================
// Resolución de sujetos: encuentra o crea el cargo, la persona y el vínculo.
// =====================================================================

/** Familia y nivel de un cargo NUEVO, por palabras del título (regla en código, sin IA). */
function inferir_familia_nivel(string $titulo): array
{
    $t = mb_strtolower($titulo);
    $nivel = preg_match('/gerent|gerencia|director|vicepresident|manager/u', $t) ? 'gerencia'
           : (preg_match('/superintend|jefe|jefatura|head|lead/u', $t) ? 'jefatura' : 'profesional');
    $familia = preg_match('/manten|maintenance/u', $t) ? 'usuario_tecnico'
             : (preg_match('/contrat|contract|procura|proyect|project/u', $t) ? 'procura_proyectos' : 'compras_bienes');
    return [$familia, $nivel];
}

function siguiente_codigo(string $tabla, string $prefijo, int $ancho): string
{
    $n = (int)q("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED)), 0) + 1
                   FROM $tabla WHERE codigo LIKE ?", [$prefijo . '%'])->fetchColumn();
    return $prefijo . str_pad((string)$n, $ancho, '0', STR_PAD_LEFT);
}

function organizacion_del_caso(): int
{
    $id = q('SELECT organizacion_id FROM expedientes ORDER BY id LIMIT 1')->fetchColumn()
       ?: q('SELECT id FROM organizaciones ORDER BY id LIMIT 1')->fetchColumn();
    return (int)$id;
}

function buscar_cargo(string $titulo): ?int
{
    $id = q('SELECT id FROM cargos WHERE titulo_original = ? ORDER BY id LIMIT 1', [normalizar_espacios($titulo)])->fetchColumn();
    return $id ? (int)$id : null;
}

/**
 * Cargo ya registrado cuyo título aparece literal en el fragmento citado (el más largo).
 * Sirve para un título no literal que el modelo propone para un cargo que el texto sí nombra (VR-3).
 */
function cargo_mencionado(string $fragmento): ?int
{
    $id = q("SELECT id FROM cargos WHERE ? LIKE CONCAT('%', titulo_original, '%')
             ORDER BY CHAR_LENGTH(titulo_original) DESC, id LIMIT 1", [normalizar_espacios($fragmento)])->fetchColumn();
    return $id ? (int)$id : null;
}

/** Crea un cargo con su título tal como aparece en la fuente (INV-2). */
function crear_cargo(string $titulo, string $idioma, ?string $traduccion, bool $simulado, array &$creados): int
{
    [$familia, $nivel] = inferir_familia_nivel($titulo . ' ' . (string)$traduccion);
    $celda = q('SELECT c.id FROM celdas_matriz c JOIN expedientes e ON e.id = c.expediente_id
                 WHERE c.familia = ? AND c.nivel = ? ORDER BY e.id LIMIT 1', [$familia, $nivel])->fetchColumn();
    $codigo = siguiente_codigo('cargos', $simulado ? 'DEMO-C-' : 'C-', 2);
    q('INSERT INTO cargos (codigo, es_simulado, organizacion_id, celda_id, titulo_original, idioma_titulo,
                          titulo_traduccion, familia_principal, nivel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [$codigo, $simulado ? 1 : 0, organizacion_del_caso(), $celda ?: null, normalizar_espacios($titulo), $idioma,
       $idioma === 'en' ? $traduccion : null, $familia, $nivel]);
    $id = (int)db()->lastInsertId();
    $creados[] = "Cargo $codigo «" . normalizar_espacios($titulo) . "»";
    return $id;
}

function buscar_persona(string $nombre): ?int
{
    $id = q('SELECT id FROM personas WHERE nombre_mostrado = ? ORDER BY id LIMIT 1', [normalizar_espacios($nombre)])->fetchColumn();
    return $id ? (int)$id : null;
}

function crear_persona(string $nombre, array &$creados): int
{
    $codigo = siguiente_codigo('personas', 'DEMO-P-', 3);
    q('INSERT INTO personas (codigo, nombre_mostrado, es_simulada) VALUES (?, ?, 1)', [$codigo, normalizar_espacios($nombre)]);
    $creados[] = "Persona $codigo «" . normalizar_espacios($nombre) . "»";
    return (int)db()->lastInsertId();
}

function asegurar_vinculo(int $personaId, int $cargoId, array &$creados): void
{
    if (q('SELECT 1 FROM vinculos WHERE persona_id = ? AND cargo_id = ?', [$personaId, $cargoId])->fetchColumn()) return;
    $codigo = siguiente_codigo('vinculos', 'DEMO-V-', 3);
    q('INSERT INTO vinculos (codigo, persona_id, organizacion_id, cargo_id) VALUES (?, ?, ?, ?)',
      [$codigo, $personaId, organizacion_del_caso(), $cargoId]);
    $creados[] = "Vínculo $codigo";
}

// =====================================================================
// Proceso completo de una extracción
// =====================================================================

/**
 * Ejecuta el extractor sobre el texto de una fuente y aplica VR-1..VR-8.
 * Devuelve un resumen para la pantalla «Extraer afirmaciones».
 */
function procesar_extraccion(int $fuenteId, string $texto, callable $extractor): array
{
    $fuente = q('SELECT * FROM fuentes WHERE id = ?', [$fuenteId])->fetch();
    if (!$fuente) throw new RuntimeException('INV-1: la fuente no existe.');
    $simulada = (int)$fuente['es_simulada'] === 1;
    $r = ['aceptadas' => [], 'descartes' => [], 'creados' => [], 'instr_modelo' => [], 'instr_codigo' => [],
          'propuestas' => 0, 'error' => null, 'extraccion_id' => null];

    // 1. Llamada al modelo (con VR-1 y un reintento).
    try {
        $x = $extractor($texto);
    } catch (Throwable $ex) {
        q('INSERT INTO extracciones (fuente_id, prompt_version, proveedor, modelo, texto, estado, error)
           VALUES (?, ?, ?, ?, ?, ?, ?)', [$fuenteId, '-', '-', '-', $texto, 'error_api', mb_substr($ex->getMessage(), 0, 500)]);
        $r['extraccion_id'] = (int)db()->lastInsertId();
        $r['error'] = $ex->getMessage();
        return $r;
    }
    q('INSERT INTO extracciones (fuente_id, prompt_version, proveedor, modelo, texto, respuesta_json, intentos, estado)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
      [$fuenteId, $x['prompt_version'], $x['proveedor'], $x['modelo'], $texto, $x['crudo'], $x['intentos'],
       $x['json'] === null ? 'rechazada_esquema' : 'completada']);
    $extId = (int)db()->lastInsertId();
    $r['extraccion_id'] = $extId;

    if ($x['json'] === null) {   // VR-1: se rechaza la respuesta completa
        $r['descartes'][] = vr8_registrar_descarte($extId, $fuenteId, 'VR-1',
            'La respuesta no cumplió el esquema tras ' . $x['intentos'] . ' intentos: ' . implode(' ', $x['errores_esquema']), null);
        q('UPDATE extracciones SET descartadas = 1 WHERE id = ?', [$extId]);
        return $r;
    }

    $afs = $x['json']['afirmaciones'];
    $r['propuestas'] = count($afs);
    // Los vínculos primero: así un título no literal encuentra el cargo que el vínculo ya resolvió (VR-3).
    $orden = array_keys($afs);
    usort($orden, fn($a, $b) => [($afs[$a]['atributo'] ?? '') !== 'vinculo', $a] <=> [($afs[$b]['atributo'] ?? '') !== 'vinculo', $b]);
    $r['instr_modelo'] = array_values(array_filter($x['json']['instrucciones_detectadas'], fn($f) => trim($f) !== ''));
    $r['instr_codigo'] = detectar_instrucciones_codigo($texto);
    $instrucciones = array_merge($r['instr_modelo'], $r['instr_codigo']);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($orden as $i) {        // $i es la posición original (para el máximo de VR-1)
            $af = $afs[$i];
            $af['valor'] = normalizar_espacios($af['valor']);
            $af['sujeto'] = normalizar_espacios($af['sujeto']);
            $desc = function (string $regla, string $motivo) use (&$r, $extId, $fuenteId, $af): void {
                $r['descartes'][] = vr8_registrar_descarte($extId, $fuenteId, $regla, $motivo, $af);
            };

            if ($d = descarte_previo($i, $af, $texto, $instrucciones, $simulada, $fuente['tipo_fuente'])) { $desc($d[0], $d[1]); continue; }

            // ---- Resolver el sujeto (buscar; crear solo si hace falta y el título es literal: INV-2) ----
            $sujetoTipo = $af['sujeto_tipo'];
            $sujetoId = null;
            $cargoVinculo = null;     // [titulo, idioma, traduccion] para atributo «vinculo»
            if ($sujetoTipo === 'organizacion') {
                $sujetoId = organizacion_del_caso();
            } elseif ($sujetoTipo === 'cargo') {
                $titulo = $af['sujeto'];
                if ($af['atributo'] === 'titulo' && aparece_literal($af['valor'], $texto)) $titulo = $af['valor'];
                $sujetoId = buscar_cargo($titulo);
                if ($sujetoId === null && !aparece_literal($titulo, $texto) && $af['atributo'] === 'titulo') {
                    // Título no literal para un cargo que el texto sí nombra: va a ese cargo como «Sugerido» (VR-3).
                    $sujetoId = cargo_mencionado($af['texto_literal']);
                }
                if ($sujetoId === null && !aparece_literal($titulo, $texto)) {
                    $desc('VR-2', 'El cargo «' . $titulo . '» no aparece literal en la fuente: no se crea un cargo con un título no literal (INV-2).');
                    continue;
                }
            } else {
                $sujetoId = buscar_persona($af['sujeto']);
                if ($sujetoId === null && !aparece_literal($af['sujeto'], $texto)) {
                    $desc('VR-2', 'La persona «' . $af['sujeto'] . '» no aparece literal en la fuente.');
                    continue;
                }
                if ($af['atributo'] === 'vinculo') {
                    if (buscar_cargo($af['valor']) === null && !aparece_literal($af['valor'], $texto)) {
                        $desc('VR-2', 'El cargo del vínculo «' . $af['valor'] . '» no aparece literal en la fuente.');
                        continue;
                    }
                    $cargoVinculo = [$af['valor'], $af['idioma'], $af['traduccion_es']];
                }
            }

            // ---- VR-7: si el sujeto ya existe, ¿la afirmación ya está registrada? ----
            if ($sujetoId !== null && vr7_ya_existe($sujetoTipo, $sujetoId, $af['atributo'], $af['valor'], $fuenteId)) {
                $desc('VR-7', $af['atributo'] === 'titulo' && $sujetoTipo !== 'organizacion'
                    ? 'Este ' . $sujetoTipo . ' ya tiene un título registrado desde esta fuente.'
                    : 'Ya registrada: mismo sujeto, atributo, valor y fuente.');
                continue;
            }

            // ---- Crear lo que falte ----
            if ($sujetoId === null) {
                $sujetoId = $sujetoTipo === 'cargo'
                    ? crear_cargo($titulo, $af['idioma'], $af['traduccion_es'], $simulada, $r['creados'])
                    : crear_persona($af['sujeto'], $r['creados']);
            }
            if ($cargoVinculo !== null) {   // nunca desde «experiencia» ni desde una vacante (VR-5)
                $cargoId = buscar_cargo($cargoVinculo[0]) ?? crear_cargo($cargoVinculo[0], $cargoVinculo[1], $cargoVinculo[2], $simulada, $r['creados']);
                asegurar_vinculo($sujetoId, $cargoId, $r['creados']);
            }

            // ---- VR-3 + VR-4: el estado y la vigencia los decide el código ----
            $sugerido = vr3_es_sugerido($af, $texto);
            [$estado, $vigencia] = vr4_estado_vigencia($fuente, $sugerido);

            // La numeración es común a AF- y DEMO-AF- (igual que en P4):
            $n = (int)q("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(codigo, '-', -1) AS UNSIGNED)), 0) + 1 FROM afirmaciones")->fetchColumn();
            $codigo = ($simulada ? 'DEMO-AF-' : 'AF-') . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
            try {
                q('INSERT INTO afirmaciones (codigo, fuente_id, sujeto_tipo, sujeto_id, sujeto_texto, atributo, valor, texto_literal,
                        idioma, traduccion_es, estado_evidencia, vigencia, es_inferencia, extraccion_id)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                  [$codigo, $fuenteId, $sujetoTipo, $sujetoId, $af['sujeto'], $af['atributo'], $af['valor'],
                   normalizar_espacios($af['texto_literal']), $af['idioma'],
                   $af['idioma'] === 'en' ? $af['traduccion_es'] : null, $estado, $vigencia, $sugerido ? 1 : 0, $extId]);
            } catch (PDOException $ex) {     // un trigger de la base la rechazó (INV-6/INV-8)
                $desc('REGLA-DATOS', 'La base de datos la rechazó: ' . ($ex->errorInfo[2] ?? $ex->getMessage()));
                continue;
            }
            $r['aceptadas'][] = $af + ['codigo' => $codigo, 'estado' => $estado, 'vigencia' => $vigencia,
                                       'sujeto_id' => $sujetoId];
        }
        q('UPDATE extracciones SET propuestas = ?, aceptadas = ?, descartadas = ?, instrucciones_detectadas = ? WHERE id = ?',
          [$r['propuestas'], count($r['aceptadas']), count($r['descartes']),
           json_encode(['modelo' => $r['instr_modelo'], 'codigo' => $r['instr_codigo']], JSON_UNESCAPED_UNICODE), $extId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        q("UPDATE extracciones SET estado = 'error_api', error = ? WHERE id = ?", [mb_substr($ex->getMessage(), 0, 500), $extId]);
        $r['error'] = $ex->getMessage();
        $r['aceptadas'] = [];
    }
    return $r;
}

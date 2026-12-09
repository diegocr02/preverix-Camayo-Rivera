<?php
use PHPUnit\Framework\TestCase;

/**
 * Auditor de vacíos (app/inc/auditor.php): estados de celda y frase de cierre.
 * Las nueve celdas son datos fijos escritos a mano con la forma que devuelve datos_auditoria().
 */
final class AuditorTest extends TestCase
{
    private const CONFIRMADA = ['codigo' => 'DEMO-AF-0007', 'estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'Vigente con evidencia'];
    private const SUGERIDA   = ['codigo' => 'DEMO-AF-0018', 'estado_evidencia' => 'Sugerido por PREVERIX', 'vigencia' => 'Vigencia pendiente'];
    private const TERCERO    = ['codigo' => 'DEMO-AF-0016', 'estado_evidencia' => 'Reportado por tercero', 'vigencia' => 'Vigente con evidencia'];

    /** Matriz 3×3 con UT-GER «no aplica»; $afs[codigo] = afirmaciones de esa celda. */
    private function matriz(array $afs): array
    {
        $celdas = [];
        $id = 1;
        foreach (['compras_bienes', 'procura_proyectos', 'usuario_tecnico'] as $f) {
            foreach (['gerencia', 'jefatura', 'profesional'] as $n) {
                $noAplica = $f === 'usuario_tecnico' && $n === 'gerencia';
                $c = ['id' => $id, 'familia' => $f, 'nivel' => $n, 'codigo_critico' => null, 'prioridad' => 'media',
                      'aplicabilidad' => $noAplica ? 'no_aplica' : 'aplica',
                      'motivo_no_aplica' => $noAplica ? 'No especifica material' : null,
                      'consulta_es' => null, 'consulta_en' => null,
                      'cargos' => [['id' => $id, 'codigo' => 'DEMO-C-' . sprintf('%02d', $id), 'titulo_original' => "Cargo $id", 'es_simulado' => 1]]];
                $c['afs'] = $afs[codigo_celda($c)] ?? [];
                $celdas[] = $c;
                $id++;
            }
        }
        return $celdas;
    }

    private function celda(array $inf, string $codigo): array
    {
        foreach ($inf['celdas'] as $c) if ($c['codigo'] === $codigo) return $c;
        $this->fail("No está la celda $codigo");
    }

    private function todasCubiertas(): array
    {
        $afs = [];
        foreach ($this->matriz([]) as $c) $afs[codigo_celda($c)] = [self::CONFIRMADA];
        return $afs;
    }

    public function test_celda_sin_afirmaciones_es_sin_evidencia_y_genera_vacio_con_motivo_y_tarea(): void
    {
        $inf = construir_informe($this->matriz(['CB-JEF' => [self::CONFIRMADA]]));
        $this->assertSame('sin_evidencia', $this->celda($inf, 'CB-GER')['estado']);
        $vacio = array_values(array_filter($inf['vacios'], fn($v) => $v['codigo'] === 'CB-GER'))[0];
        $this->assertNotEmpty($vacio['motivo']);
        $this->assertNotEmpty($vacio['tarea_correctiva']);
    }

    public function test_celda_solo_con_afirmaciones_sugeridas_es_solo_sugerida(): void
    {
        $this->assertSame('solo_sugerida', estado_celda('aplica', [self::SUGERIDA]));
        $inf = construir_informe($this->matriz(['PP-PRO' => [self::SUGERIDA]]));
        $this->assertSame('solo_sugerida', $this->celda($inf, 'PP-PRO')['estado']);
        // Una de tercero, sin confirmación del cliente, deja la celda en evidencia parcial.
        $this->assertSame('evidencia_parcial', estado_celda('aplica', [self::SUGERIDA, self::TERCERO]));
    }

    public function test_celda_con_afirmacion_confirmada_y_vigente_es_con_evidencia_del_cliente_y_no_es_vacio(): void
    {
        $inf = construir_informe($this->matriz(['CB-JEF' => [self::SUGERIDA, self::CONFIRMADA]]));
        $this->assertSame('con_evidencia_cliente', $this->celda($inf, 'CB-JEF')['estado']);
        $this->assertNotContains('CB-JEF', array_column($inf['vacios'], 'codigo'));
        // Confirmada pero con vigencia pendiente no basta.
        $this->assertSame('evidencia_parcial', estado_celda('aplica', [['estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'Vigencia pendiente']]));
        $this->assertSame('no_aplica', $this->celda($inf, 'UT-GER')['estado']);
    }

    public function test_todas_las_celdas_cubiertas_muestran_la_frase_de_cierre_textual_y_nunca_cobertura_total(): void
    {
        $inf = construir_informe($this->matriz($this->todasCubiertas()));
        $this->assertSame([], $inf['vacios']);
        $this->assertSame('Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos.', $inf['resumen']);
        $this->assertStringNotContainsStringIgnoringCase('cobertura total', $inf['resumen']);
    }

    public function test_la_simulacion_de_a2_cubre_todo_sin_cambiar_los_datos(): void
    {
        $datos = $this->matriz([]);
        $copia = $datos;
        $sim = construir_informe($datos, 1, true);
        $this->assertSame(FRASE_CIERRE, $sim['resumen']);
        $this->assertSame($copia, $datos, 'La simulación no modifica los datos de entrada.');
        $this->assertCount(8, construir_informe($datos)['vacios'], 'Sin simular, las 8 celdas que aplican siguen siendo vacíos.');
    }

    public function test_el_contrato_rechaza_un_resumen_que_declare_cobertura_total(): void
    {
        $errores = validar_informe_auditor(['vacios' => [], 'resumen' => 'Cobertura total del cliente.']);
        $this->assertNotEmpty($errores);
    }
}

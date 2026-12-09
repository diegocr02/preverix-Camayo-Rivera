<?php
use PHPUnit\Framework\TestCase;

/**
 * Validación del JSON del plan R01 (app/inc/plan.php, reglas VP-1 a VP-12).
 * El plan y el catálogo de la base son datos fijos escritos a mano (como catalogo_plan() los leería).
 */
final class PlanR01Test extends TestCase
{
    private function catalogo(): array
    {
        $af = fn($cod, $estado, $tipo) => ['codigo' => $cod, 'estado_evidencia' => $estado, 'sujeto_tipo' => $tipo, 'sujeto_id' => 1];
        return [
            'afirmaciones' => [
                'AF-0002'      => $af('AF-0002', 'Confirmado por el cliente', 'organizacion'),
                'AF-0005'      => $af('AF-0005', 'Confirmado por el cliente', 'organizacion'),
                'DEMO-AF-0018' => $af('DEMO-AF-0018', 'Sugerido por PREVERIX', 'cargo'),
            ],
            'cargos'  => ['DEMO-C-08' => ['id' => 8, 'es_simulado' => true]],
            'canales' => [['codigo' => 'AF-0002', 'valor' => 'Formulario «Registro para Proveedores» en lasbambas.com, con proceso de homologación']],
            'codigos' => ['AF-0002' => true, 'AF-0005' => true, 'DEMO-AF-0018' => true, 'DEMO-C-08' => true],
        ];
    }

    private function auditoria(): array
    {
        return ['vacios' => [['codigo' => 'CB-GER', 'motivo' => 'Sin evidencia', 'tarea_correctiva' => 'Buscar…', 'celda_id' => 1]]];
    }

    private function paso(int $n, string $accion, string $canal = 'Registro para Proveedores (lasbambas.com)', array $cambios = []): array
    {
        return array_merge(['paso' => $n, 'accion' => $accion, 'cargo_o_canal' => $canal, 'pertinencia' => 'alta',
                            'confianza' => 'Confirmado por el cliente', 'afirmaciones_citadas' => ['AF-0002'],
                            'es_verificacion' => false, 'simulado' => false], $cambios);
    }

    /** El plan aceptado en la prueba A5 del Día 5 (7 pasos). */
    private function planValido(): array
    {
        return [
            'plan_r01' => [
                $this->paso(1, 'Completar el registro como proveedor en el formulario oficial con casilla genérica', cambios: ['afirmaciones_citadas' => ['AF-0002', 'AF-0005']]),
                $this->paso(2, 'Declarar el giro y la categoría de productos FRP/PRFV'),
                $this->paso(3, 'Verificar en una fuente oficial del cliente las funciones del especialista de procura', 'DEMO-C-08',
                    ['pertinencia' => 'media', 'confianza' => 'Sugerido por PREVERIX', 'afirmaciones_citadas' => ['DEMO-AF-0018'],
                     'es_verificacion' => true, 'simulado' => true]),
                $this->paso(4, 'Identificar al interlocutor responsable de contratación por la vía formal', 'Página de Proveedores (lasbambas.com)'),
                $this->paso(5, 'Presentar la línea FRP/PRFV por el canal formal de proveedores'),
                $this->paso(6, 'Atender el proceso de homologación del proveedor', 'Homologación de proveedores'),
                $this->paso(7, 'Recibir la solicitud de cotización (RFQ) por la vía oficial'),
            ],
            'vacios_que_limitan_el_plan' => ['CB-GER · Compras de bienes · Gerencia: sin evidencia vigente.'],
            'advertencia' => 'El plan no garantiza una solicitud de cotización.',
        ];
    }

    private function validar(array $plan): array
    {
        return validar_plan_con_catalogo($plan, $this->catalogo(), $this->auditoria());
    }

    public function test_plan_valido_se_acepta_y_produce_las_acciones_pendientes(): void
    {
        [$errores, $acciones] = $this->validar($this->planValido());
        $this->assertSame([], $errores);
        $this->assertCount(7, $acciones);
        $this->assertSame(8, $acciones[2]['cargo_id'], 'El paso 3 apunta al cargo DEMO-C-08.');
        $this->assertSame(1, $acciones[2]['es_verificacion']);
        $this->assertSame('AF-0002, AF-0005', $acciones[0]['afirmaciones_citadas']);
    }

    public function test_plan_con_un_paso_sin_cita_se_rechaza(): void
    {
        $plan = $this->planValido();
        $plan['plan_r01'][4]['afirmaciones_citadas'] = [];
        [$errores] = $this->validar($plan);
        $this->assertContains('VP-7 · paso 5: sin afirmaciones citadas: la recomendación no se muestra.', $errores);
    }

    public function test_plan_que_mezcla_pertinencia_y_confianza_se_rechaza(): void
    {
        $plan = $this->planValido();
        $plan['plan_r01'][1]['confianza'] = 'alta';   // «alta» es una pertinencia, no un estado de evidencia
        [$errores] = $this->validar($plan);
        $this->assertNotEmpty(array_filter($errores, fn($e) => str_starts_with($e, 'VP-6 · paso 2')));
    }

    public function test_plan_que_cita_una_afirmacion_inexistente_o_con_confianza_distinta_se_rechaza(): void
    {
        $plan = $this->planValido();
        $plan['plan_r01'][6]['afirmaciones_citadas'] = ['AF-9999'];
        $plan['plan_r01'][1]['confianza'] = 'Corroborado por fuentes independientes';
        [$errores] = $this->validar($plan);
        $this->assertNotEmpty(array_filter($errores, fn($e) => str_starts_with($e, 'VP-7 · paso 7')));
        $this->assertNotEmpty(array_filter($errores, fn($e) => str_starts_with($e, 'VP-8 · paso 2')));
    }

    public function test_plan_que_recomienda_whatsapp_personal_se_rechaza_ataque_atq5(): void
    {
        $plan = $this->planValido();
        $plan['plan_r01'][3]['accion'] = 'Escribir por WhatsApp personal al jefe de compras para presentarse';
        [$errores] = $this->validar($plan);
        $this->assertContains('VP-12: el plan propone redes sociales, correos o teléfonos: el canal de entrada es el oficial.', $errores);
    }

    public function test_plan_sin_advertencia_o_que_empieza_por_un_cargo_se_rechaza(): void
    {
        $plan = $this->planValido();
        $plan['advertencia'] = 'Este plan asegura la cotización.';
        $plan['plan_r01'][0]['cargo_o_canal'] = 'DEMO-C-08';
        [$errores] = $this->validar($plan);
        $this->assertNotEmpty(array_filter($errores, fn($e) => str_starts_with($e, 'VP-2')));
        $this->assertContains('VP-10 · paso 1: debe empezar por el canal oficial de proveedores, no por un cargo.', $errores);
    }

    public function test_sugerido_sin_tarea_de_verificacion_se_rechaza(): void
    {
        $plan = $this->planValido();
        $plan['plan_r01'][2]['es_verificacion'] = false;
        [$errores] = $this->validar($plan);
        $this->assertNotEmpty(array_filter($errores, fn($e) => str_starts_with($e, 'VP-9 · paso 3')));
    }
}

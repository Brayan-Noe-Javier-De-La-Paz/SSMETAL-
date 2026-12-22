<?php

namespace Tests\Unit;

use App\Models\Attachment;
use App\Models\CarRequest;
use App\Models\Order;
use App\Models\ValidationForm;
use App\Services\Quality\ValidationFormService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ValidationFormCyclePartitionTest extends TestCase
{
    public function test_open_car_does_not_advance_cycle_until_attended(): void
    {
        $service = app(ValidationFormService::class);

        $order = new Order(['codigo' => 'SSMF-PF-2026-00001']);
        $order->id = 1;
        $order->setRelation('carRequests', new Collection([
            new CarRequest(['codigo' => 'SSMF-CAR-2026-00001', 'numero_ciclo' => 1, 'estado' => 'abierto']),
        ]));

        $this->assertSame(1, $service->activeCycleNumberForOrder($order));

        $order->setRelation('carRequests', new Collection([
            new CarRequest(['codigo' => 'SSMF-CAR-2026-00001', 'numero_ciclo' => 1, 'estado' => 'atendido']),
        ]));

        $this->assertSame(2, $service->activeCycleNumberForOrder($order));
    }

    public function test_cycle_two_keeps_base_and_cycle_two_docs_in_active_and_archives_cycle_one_car_and_forms(): void
    {
        $service = app(ValidationFormService::class);

        $order = new Order(['codigo' => 'SSMF-PF-2026-00001']);
        $order->id = 1;
        $order->setRelation('carRequests', new Collection([
            new CarRequest(['codigo' => 'SSMF-CAR-2026-00001', 'numero_ciclo' => 1, 'estado' => 'atendido']),
        ]));

        $formIngC1 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_ING_RDM,
            'folio' => 'SSMF-F-ING-RDM-2026-00001',
            'adjunto_firmado_id' => 11,
            'datos_json' => ['ciclo' => 1],
        ]);
        $formCclC1 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_CCL_RDM,
            'folio' => 'SSMF-F-CCL-RDM-2026-00001',
            'adjunto_firmado_id' => 13,
            'datos_json' => ['ciclo' => 1],
        ]);
        $formIngC2 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_ING_RDM,
            'folio' => 'SSMF-F-ING-RDM-2026-00002',
            'adjunto_firmado_id' => 21,
            'datos_json' => ['ciclo' => 2],
        ]);

        $mkAtt = static function (int $id, string $cat, string $name, string $notes = '', string $path = ''): Attachment {
            $a = new Attachment([
                'categoria' => $cat,
                'nombre_original' => $name,
                'notas' => $notes,
                'ruta_storage' => $path,
            ]);
            $a->id = $id;

            return $a;
        };

        $attachments = new Collection([
            // Permanent base order docs -> stay active
            $mkAtt(1, 'orden_compra_interna', 'OC_Interna.pdf'),
            $mkAtt(2, 'dibujo_bosquejo', 'bosquejo.pdf'),
            $mkAtt(3, 'dibujo_modelo', 'modelo.pdf'),
            $mkAtt(4, 'acreditacion_visual', 'foto.png'),

            // Cycle 1 dimensional + verdict + CAR + evidence -> move to previous
            $mkAtt(10, 'formato_f_ing_rdm_generado', 'F-ING-RDM_SSMF-PF-2026-00001_OCI-1.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00001) generado automáticamente'),
            $mkAtt(11, 'formato_f_ing_rdm_firmado', 'F-ING-RDM_C1_FIRMADO.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00001) firmado'),
            $mkAtt(12, 'formato_f_ccl_rdm_generado', 'F-CCL-RDM_SSMF-PF-2026-00001_OCI-1.pdf', 'Formato F-CCL-RDM (SSMF-F-CCL-RDM-2026-00001) generado automáticamente'),
            $mkAtt(13, 'formato_f_ccl_rdm_firmado', 'F-CCL-RDM_C1_FIRMADO.pdf', 'Formato F-CCL-RDM (SSMF-F-CCL-RDM-2026-00001) firmado'),
            $mkAtt(14, 'formato_car_apertura_generado', 'RECHAZO-CAR_SSMF-PF-2026-00001_OCI-1_C1.pdf', 'Dictamen de rechazo CAR (Ciclo #1) generado por Calidad'),
            $mkAtt(15, 'formato_car_apertura_firmado', 'APERTURA_CAR_C1_SSMF-PF-2026-00001_FIRMADO.pdf', 'Formato de apertura CAR (Ciclo #1) firmado'),
            $mkAtt(16, 'formato_car_generado', 'SSMF-CAR-2026-00001_SSMF-PF-2026-00001_OCI-1.pdf', 'Formato CAR (SSMF-CAR-2026-00001 · Ciclo #1) generado automáticamente'),
            $mkAtt(17, 'formato_car_firmado', 'SSMF-CAR-2026-00001_FIRMADO.pdf', 'Formato CAR (SSMF-CAR-2026-00001 · Ciclo #1) firmado'),
            $mkAtt(18, 'evidencia_car', 'evidencia_1.pdf', 'Evidencia de CAR SSMF-CAR-2026-00001'),

            // Cycle 2 dimensional (same filename as C1 generated!) -> stay active
            $mkAtt(20, 'formato_f_ing_rdm_generado', 'F-ING-RDM_SSMF-PF-2026-00001_OCI-1.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00002) generado automáticamente'),
            $mkAtt(21, 'formato_f_ing_rdm_firmado', 'F-ING-RDM_C2_FIRMADO.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00002) firmado'),
        ]);

        $partition = $service->partitionAttachmentsForCycle(
            $order,
            $attachments,
            new Collection([$formIngC1, $formCclC1, $formIngC2]),
        );

        $this->assertSame(2, $partition['cycle']);
        $this->assertEqualsCanonicalizing([1, 2, 3, 4, 20, 21], $partition['active']->pluck('id')->all());
        $this->assertEqualsCanonicalizing([10, 11, 12, 13, 14, 15, 16, 17, 18], $partition['previous']->pluck('id')->all());
        $this->assertSame([1], array_keys($partition['previousByCycle']));
        $this->assertEqualsCanonicalizing([10, 11, 12, 13, 14, 15, 16, 17, 18], $partition['previousByCycle'][1]->pluck('id')->all());
    }

    public function test_cycle_three_groups_previous_attachments_by_cycle_descending(): void
    {
        $service = app(ValidationFormService::class);

        $order = new Order(['codigo' => 'SSMF-PF-2026-00001']);
        $order->id = 1;
        $order->setRelation('carRequests', new Collection([
            new CarRequest(['codigo' => 'SSMF-CAR-2026-00001', 'numero_ciclo' => 1, 'estado' => 'atendido']),
            new CarRequest(['codigo' => 'SSMF-CAR-2026-00002', 'numero_ciclo' => 2, 'estado' => 'atendido']),
        ]));

        $formIngC1 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_ING_RDM,
            'folio' => 'SSMF-F-ING-RDM-2026-00001',
            'adjunto_firmado_id' => 11,
            'datos_json' => ['ciclo' => 1],
        ]);
        $formIngC2 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_ING_RDM,
            'folio' => 'SSMF-F-ING-RDM-2026-00002',
            'adjunto_firmado_id' => 21,
            'datos_json' => ['ciclo' => 2],
        ]);
        $formIngC3 = new ValidationForm([
            'tipo_formato' => ValidationForm::TYPE_ING_RDM,
            'folio' => 'SSMF-F-ING-RDM-2026-00003',
            'adjunto_firmado_id' => 31,
            'datos_json' => ['ciclo' => 3],
        ]);

        $mkAtt = static function (int $id, string $cat, string $name, string $notes = ''): Attachment {
            $a = new Attachment([
                'categoria' => $cat,
                'nombre_original' => $name,
                'notas' => $notes,
            ]);
            $a->id = $id;

            return $a;
        };

        $attachments = new Collection([
            $mkAtt(1, 'orden_compra_interna', 'OC.pdf'),
            $mkAtt(11, 'formato_f_ing_rdm_firmado', 'ING_C1.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00001) firmado'),
            $mkAtt(12, 'evidencia_car', 'ev1.pdf', 'Evidencia de CAR SSMF-CAR-2026-00001'),
            $mkAtt(21, 'formato_f_ing_rdm_firmado', 'ING_C2.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00002) firmado'),
            $mkAtt(22, 'formato_car_apertura_firmado', 'APERTURA_CAR_C2_SSMF-PF-2026-00001_FIRMADO.pdf', 'Formato de apertura CAR (Ciclo #2) firmado'),
            $mkAtt(23, 'evidencia_car', 'ev2.pdf', 'Evidencia de CAR SSMF-CAR-2026-00002'),
            $mkAtt(31, 'formato_f_ing_rdm_firmado', 'ING_C3.pdf', 'Formato F-ING-RDM (SSMF-F-ING-RDM-2026-00003) firmado'),
        ]);

        $partition = $service->partitionAttachmentsForCycle(
            $order,
            $attachments,
            new Collection([$formIngC1, $formIngC2, $formIngC3]),
        );

        $this->assertSame(3, $partition['cycle']);
        $this->assertEqualsCanonicalizing([1, 31], $partition['active']->pluck('id')->all());
        $this->assertSame([2, 1], array_keys($partition['previousByCycle']));
        $this->assertEqualsCanonicalizing([21, 22, 23], $partition['previousByCycle'][2]->pluck('id')->all());
        $this->assertEqualsCanonicalizing([11, 12], $partition['previousByCycle'][1]->pluck('id')->all());
    }
}
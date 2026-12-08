<?php

namespace Tests\Unit;

use App\Support\Format;
use App\Support\Labels;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LabelsTest extends TestCase
{
    public function test_known_keys_return_their_label(): void
    {
        $this->assertSame('En proceso', Labels::get('furnace_status', 'en_proceso'));
        $this->assertSame('Terminada', Labels::get('work_order_status', 'terminado'));
        $this->assertSame('Administrador', Labels::get('profile', 'administrador'));
        $this->assertSame('Fundición', Labels::get('material_kind', 'fundicion'));
        $this->assertSame('Modelo', Labels::get('material_kind', 'modelo'));
    }

    public function test_unknown_key_is_humanized_and_empty_is_dash(): void
    {
        $this->assertSame('Fuera de servicio', Labels::get('furnace_status', 'fuera_de_servicio'));
        $this->assertSame(Format::EMPTY, Labels::get('furnace_status', null));
    }

    public function test_unknown_group_fails_fast(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Labels::get('no_existe', 'x');
    }

    public function test_badge_variants(): void
    {
        $this->assertSame('ok', Labels::badge('furnace_status', 'disponible'));
        $this->assertSame('warn', Labels::badge('furnace_status', 'mantenimiento'));
        $this->assertSame('bad', Labels::badge('verdict', 'rechazado'));
        $this->assertSame('bad', Labels::badge('car_status', 'abierto'));
        $this->assertSame('warn', Labels::badge('car_status', 'atendido'));
        $this->assertSame('ok', Labels::badge('car_status', 'cerrado'));
        $this->assertSame('bad', Labels::badge('car_type', 'CAR'));
        $this->assertSame('warn', Labels::badge('car_type', 'SCAR'));
        $this->assertSame('info', Labels::badge('drawing_status', 'levantamiento_ingenieria'));
        $this->assertSame('ok', Labels::badge('model_stage_status', 'liberado'));
        $this->assertSame('neutral', Labels::badge('material_load_family', 'hierro_gris'));
        $this->assertSame('info', Labels::badge('material_load_family', 'acero'));
        $this->assertSame('info', Labels::badge('material_kind', 'fundicion'));
        $this->assertSame('warn', Labels::badge('material_kind', 'modelo'));
        $this->assertSame('neutral', Labels::badge('profile', 'operador'));
    }

    public function test_options_are_ready_for_selects(): void
    {
        $this->assertSame(['disponible', 'en_proceso', 'mantenimiento'], array_keys(Labels::options('furnace_status')));
        $this->assertArrayHasKey('orden_compra_interna', Labels::options('attachment_category'));
        $this->assertArrayHasKey('dibujo_bosquejo', Labels::options('attachment_category'));
        $this->assertArrayHasKey('CAR', Labels::options('car_type'));
        $this->assertArrayHasKey('SCAR', Labels::options('car_type'));
        $this->assertArrayHasKey('acreditacion_visual', Labels::options('attachment_category'));
        $this->assertArrayHasKey('hoja_proceso', Labels::options('attachment_category'));
        $this->assertSame(
            ['fabricacion_interna', 'dano_almacen', 'dano_cliente', 'proveedor_externo'],
            array_keys(Labels::options('car_origin_category')),
        );
    }

    public function test_label_options_never_combine_two_options_with_slash(): void
    {
        $groups = [
            'profile',
            'furnace_status',
            'order_type',
            'material_kind',
            'work_order_kind',
            'work_order_status',
            'verdict',
            'melt_slot',
            'melt_status',
            'model_status',
            'checklist_status',
            'entry_flow',
            'route_flow',
            'car_status',
            'car_type',
            'car_origin_category',
            'drawing_status',
            'model_stage_status',
            'model_origin',
            'material_load_family',
            'model_ownership',
            'model_movement',
            'attachment_category',
        ];

        foreach ($groups as $group) {
            foreach (Labels::options($group) as $key => $label) {
                $this->assertStringNotContainsString('/', $label, "La etiqueta {$group}.{$key} combina opciones con '/'.");
            }
        }
    }
}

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
        $this->assertSame('neutral', Labels::badge('profile', 'operador'));
    }

    public function test_options_are_ready_for_selects(): void
    {
        $this->assertSame(['disponible', 'en_proceso', 'mantenimiento'], array_keys(Labels::options('furnace_status')));
    }
}

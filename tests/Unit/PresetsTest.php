<?php

namespace Tests\Unit;

use App\Support\Ui\Presets;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PresetsTest extends TestCase
{
    public function test_cls_joins_keys(): void
    {
        $classes = Presets::cls('btn.base', 'btn.primary', 'btn.md');

        $this->assertStringContainsString('min-h-11', $classes);
        $this->assertStringContainsString('from-ember-500', $classes);
        $this->assertStringContainsString('px-4', $classes);
    }

    public function test_unknown_key_fails_fast(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Presets::get('btn.no_existe');
    }

    public function test_every_preset_is_a_non_empty_string_without_hex_colors(): void
    {
        foreach (Presets::all() as $group => $items) {
            foreach ($items as $name => $classes) {
                $this->assertNotSame('', trim($classes), "{$group}.{$name} está vacío");
                $this->assertDoesNotMatchRegularExpression('/#[0-9a-fA-F]{3,6}\b/', $classes, "{$group}.{$name} usa un color hex suelto");
            }
        }
    }

    public function test_touch_targets_meet_the_minimum(): void
    {
        $this->assertStringContainsString('min-h-11', Presets::get('btn.base'));
        $this->assertStringContainsString('min-h-11', Presets::get('field.control'));
        $this->assertStringContainsString('text-base', Presets::get('field.control'));
    }
}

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
        $this->assertStringContainsString('from-ember-600', $classes);
        $this->assertStringContainsString('to-fire-700', $classes);
        $this->assertStringContainsString('hover:from-ember-500', $classes);
        $this->assertStringContainsString('hover:to-fire-600', $classes);
        $this->assertStringContainsString('font-semibold', $classes);
        $this->assertStringContainsString('px-4', $classes);
    }

    public function test_modal_glass_and_semaphore_badges_exist(): void
    {
        $this->assertSame('glass-modal', Presets::get('card.modal'));
        $this->assertSame('glass-2', Presets::get('card.raised'));
        $this->assertStringContainsString('overscroll-contain', Presets::get('modal.backdrop'));
        $this->assertStringContainsString('overscroll-contain', Presets::get('modal.body'));
        $this->assertStringContainsString('overscroll-contain', Presets::get('drawer.backdrop'));
        $this->assertStringContainsString('overscroll-contain', Presets::get('drawer.body'));

        foreach (['ok', 'warn', 'ember', 'bad', 'info'] as $state) {
            $this->assertSame("badge-{$state}", Presets::get("badge.{$state}"));
        }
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

    public function test_page_container_defines_vertical_section_spacing(): void
    {
        $container = Presets::get('page.container');

        $this->assertStringContainsString('space-y-', $container);
        $this->assertStringContainsString('@container/page', $container);
        $this->assertStringNotContainsString('max-w-480', $container);
    }

    public function test_pagination_presets_exist_and_meet_touch_targets(): void
    {
        $this->assertStringContainsString('glass-1', Presets::get('pagination.nav'));
        $this->assertStringContainsString('min-h-11', Presets::get('pagination.btn'));
        $this->assertStringContainsString('ember-400', Presets::get('pagination.active'));
        $this->assertStringContainsString('min-h-11', Presets::get('pagination.disabled'));
    }

    public function test_table_presets_include_container_and_compact_variants(): void
    {
        $this->assertStringContainsString('@container/table', Presets::get('table.wrapper'));
        $this->assertStringContainsString('px-4', Presets::get('table.padded'));
        $this->assertStringContainsString('px-2.5', Presets::get('table.compact'));
    }

    public function test_secondary_button_alert_help_and_chip_count_presets_exist(): void
    {
        $this->assertStringContainsString('ember-400', Presets::get('btn.secondary'));
        $this->assertStringContainsString('border-ember-400/60', Presets::get('btn.quick'));
        $this->assertStringContainsString('bg-ember-500/20', Presets::get('btn.quick'));
        $this->assertStringContainsString('animate-fade-up', Presets::get('alert.base'));
        $this->assertStringContainsString('border-ok/35', Presets::get('alert.ok'));
        $this->assertStringContainsString('border-bad/35', Presets::get('alert.bad'));
        $this->assertStringContainsString('glass-1', Presets::get('help.panel'));
        $this->assertStringContainsString('tabular-nums', Presets::get('chip.count'));
    }
}

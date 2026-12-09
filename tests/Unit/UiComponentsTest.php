<?php

namespace Tests\Unit;

use App\Models\CastingLevel;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    public function test_badge_takes_label_and_color_from_labels(): void
    {
        $html = Blade::render('<x-ui.badge group="furnace_status" value="mantenimiento" />');

        $this->assertStringContainsString('Mantenimiento', $html);
        $this->assertStringContainsString('badge-warn', $html);
    }

    public function test_btn_renders_link_or_button(): void
    {
        $link = Blade::render('<x-ui.btn href="/ots/nueva" icon="action.add">Alta</x-ui.btn>');
        $button = Blade::render('<x-ui.btn variant="danger">Borrar</x-ui.btn>');

        $this->assertStringContainsString('<a href="/ots/nueva"', $link);
        $this->assertStringContainsString('data-icon="action.add"', $link);
        $this->assertStringContainsString('<button ', $button);
        $this->assertStringContainsString('type="button"', $button);
        $this->assertStringContainsString('text-bad', $button);
    }

    public function test_tw_merge_overrides_base_classes(): void
    {
        $html = Blade::render('<x-ui.btn class="px-8">Ancho</x-ui.btn>');

        $this->assertStringContainsString('px-8', $html);
        $this->assertStringNotContainsString('px-4', $html);
    }

    public function test_table_swaps_to_cards_below_md_only_when_cards_are_given(): void
    {
        $plain = Blade::render('<x-ui.table><table></table></x-ui.table>');
        $withCards = Blade::render('<x-ui.table><table></table><x-slot:cards><div>tarjeta</div></x-slot:cards></x-ui.table>');
        $compact = Blade::render('<x-ui.table compact><table></table></x-ui.table>');

        $this->assertStringNotContainsString('hidden md:block', $plain);
        $this->assertStringContainsString('overflow-x-auto', $plain);
        $this->assertStringContainsString('[&_th]:px-4', $plain);
        $this->assertStringNotContainsString('[&_th]:px-2.5', $plain);
        $this->assertStringContainsString('hidden md:block', $withCards);
        $this->assertStringContainsString('md:hidden', $withCards);
        $this->assertStringContainsString('tarjeta', $withCards);
        $this->assertStringContainsString('[&_th]:px-2.5', $compact);
        $this->assertStringNotContainsString('[&_th]:px-4', $compact);
    }

    public function test_kpi_card_and_page_header(): void
    {
        $kpi = Blade::render('<x-ui.kpi label="Kg pendientes" value="17,235 kg" icon="kpi.pending_kg" hint="70 partidas" />');
        $header = Blade::render('<x-ui.page-header title="Pedidos" icon="view.orders"><x-ui.btn>Nuevo</x-ui.btn></x-ui.page-header>');

        $this->assertStringContainsString('17,235 kg', $kpi);
        $this->assertStringContainsString('70 partidas', $kpi);
        $this->assertStringContainsString('truncate', $header);
        $this->assertStringContainsString('Nuevo', $header);
    }

    public function test_progress_is_clamped_and_accessible(): void
    {
        $html = Blade::render('<x-ui.progress :value="250" label="Avance" />');

        $this->assertStringContainsString('aria-valuenow="100"', $html);
        $this->assertStringContainsString('role="progressbar"', $html);
    }

    public function test_empty_state_and_card(): void
    {
        $empty = Blade::render('<x-ui.empty title="Sin pedidos" hint="Crea el primero" />');
        $card = Blade::render('<x-ui.card title="Hornos" icon="nav.furnaces">contenido</x-ui.card>');

        $this->assertStringContainsString('Sin pedidos', $empty);
        $this->assertStringContainsString('glass-2', $card);
        $this->assertStringContainsString('contenido', $card);
    }

    public function test_modal_drawer_and_confirm_warning_use_glass_modal(): void
    {
        $modal = Blade::render('<x-ui.modal name="m1" title="Fusión">Cuerpo</x-ui.modal>');
        $drawer = Blade::render('<x-ui.drawer name="d1" title="OT-1">Detalle</x-ui.drawer>');
        $warning = Blade::render('<x-ui.confirm-warning name="w1" title="Subcarga" message="Carga al 60%" />');

        $this->assertStringContainsString('glass-modal', $modal);
        $this->assertStringContainsString('role="dialog"', $modal);
        $this->assertStringContainsString('glass-modal', $drawer);
        $this->assertStringContainsString('sm:w-112', $drawer);
        $this->assertStringContainsString('Carga al 60%', $warning);
        $this->assertStringContainsString('Motivo de autorización', $warning);
    }

    public function test_tabs_checklist_and_toast(): void
    {
        $tabs = Blade::render('<x-ui.tabs :tabs="[\'a\' => [\'label\' => \'Uno\'], \'b\' => [\'label\' => \'Dos\']]">Panel</x-ui.tabs>');
        $checklist = Blade::render('<x-ui.checklist :steps="[[\'number\' => 1, \'title\' => \'Moldeo\', \'area\' => \'Piso\', \'status\' => \'active\']]" />');
        $toast = Blade::render('<x-ui.toast />');

        $this->assertStringContainsString('role="tablist"', $tabs);
        $this->assertStringContainsString('Uno', $tabs);
        $this->assertStringContainsString('Moldeo', $checklist);
        $this->assertStringContainsString('badge-ember', $checklist);
        $this->assertStringContainsString('role="status"', $toast);
    }

    public function test_alert_help_tip_secondary_btn_and_transitions(): void
    {
        $alert = Blade::render('<x-ui.alert variant="warn" title="Modelo faltante" dismissible actionLabel="Ir a Almacén" actionHref="/almacen">Falta registrar el modelo.</x-ui.alert>');
        $help = Blade::render('<x-ui.help-tip title="Guía rápida" :steps="[\'Paso uno\', \'Paso dos\']" />');
        $secondary = Blade::render('<x-ui.btn variant="secondary" icon="action.create_work_order">Levantar OT</x-ui.btn>');
        $modal = Blade::render('<x-ui.modal name="m2" title="Prueba">Cuerpo</x-ui.modal>');
        $drawer = Blade::render('<x-ui.drawer name="d2" title="Panel">Cuerpo</x-ui.drawer>');

        $this->assertStringContainsString('role="alert"', $alert);
        $this->assertStringContainsString('Modelo faltante', $alert);
        $this->assertStringContainsString('Cerrar aviso', $alert);
        $this->assertStringContainsString('Ir a Almacén', $alert);
        $this->assertStringContainsString('Guía rápida', $help);
        $this->assertStringContainsString('Paso uno', $help);
        $this->assertStringContainsString('border-ember-400/35', $secondary);
        $this->assertStringContainsString('x-transition:enter', $modal);
        $this->assertStringContainsString('translate-x-full', $drawer);
    }

    public function test_dropzone_renders_empty_state_and_accepts_wire_model(): void
    {
        $html = Blade::render('<x-ui.dropzone name="evidencia_archivo" label="Dibujo o bosquejo" wire-model="evidencia_archivo" accept=".pdf,.dwg,.jpg" required />');

        $this->assertStringContainsString('Dibujo o bosquejo', $html);
        $this->assertStringContainsString('wire:model="evidencia_archivo"', $html);
        $this->assertStringContainsString('.pdf,.PDF,.dwg,.DWG,.jpg,.JPG', $html);
        $this->assertStringContainsString('livewire-upload-error', $html);
        $this->assertStringContainsString('Arrastra tu archivo aquí', $html);
    }

    public function test_modal_and_drawer_close_button_prop_and_confirm_warning_hides_x(): void
    {
        $modalInfo = Blade::render('<x-ui.modal name="m-info" title="Aviso">Mensaje</x-ui.modal>');
        $modalForm = Blade::render('<x-ui.modal name="m-form" title="Nuevo" :close-button="false">Campos</x-ui.modal>');
        $drawerInfo = Blade::render('<x-ui.drawer name="d-info" title="Ficha">Detalle</x-ui.drawer>');
        $drawerForm = Blade::render('<x-ui.drawer name="d-form" title="Avance" :close-button="false">Campos</x-ui.drawer>');
        $warning = Blade::render('<x-ui.confirm-warning name="w-no-x" title="Subcarga" message="Carga al 60%" />');

        $this->assertStringContainsString('Cerrar modal', $modalInfo);
        $this->assertStringNotContainsString('Cerrar modal', $modalForm);
        $this->assertStringContainsString('Cerrar panel', $drawerInfo);
        $this->assertStringNotContainsString('Cerrar panel', $drawerForm);
        $this->assertStringContainsString('Cancelar', $warning);
        $this->assertStringNotContainsString('Cerrar modal', $warning);
    }

    public function test_quick_button_renders_prominent_variant_and_skips_magic_wire_target(): void
    {
        $html = Blade::render('<x-ui.btn size="sm" variant="quick" icon="action.add" wire:click="$dispatch(\'open-quick-catalog\', { kind: \'level\' })">Nuevo nivel</x-ui.btn>');

        $this->assertStringContainsString('border-ember-400/60', $html);
        $this->assertStringContainsString('bg-ember-500/20', $html);
        $this->assertStringContainsString('data-icon="action.add"', $html);
        $this->assertStringContainsString('Nuevo nivel', $html);
        $this->assertStringNotContainsString('wire:target="$dispatch', $html);
    }

    public function test_casting_level_spec_component_renders_included_characteristics_and_default_badge(): void
    {
        $level = new CastingLevel([
            'nivel' => 3,
            'nombre' => 'Nivel 3',
            'caracteristicas' => CastingLevel::defaultCharacteristicsForLevel(3),
            'es_predeterminado' => true,
        ]);

        $html = Blade::render('<x-ui.casting-level-spec :level="$level" :total-characteristics="8" />', ['level' => $level]);

        $this->assertStringContainsString('Alcance · Nivel 3', $html);
        $this->assertStringContainsString('Estándar', $html);
        $this->assertStringContainsString('75%', $html);
        $this->assertStringContainsString('6/8 pruebas', $html);
        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('Análisis químico', $html);
        $this->assertStringContainsString('Partículas magnéticas', $html);

        $skeleton = Blade::render('<x-ui.casting-level-spec :level="null" :expanded="true" :total-characteristics="8" />');
        $this->assertStringContainsString('Sin seleccionar', $skeleton);
        $this->assertStringContainsString('0%', $skeleton);
        $this->assertStringContainsString('0/8 pruebas', $skeleton);
        $this->assertStringContainsString('Selecciona un nivel de fundición', $skeleton);

        $hidden = Blade::render('<x-ui.casting-level-spec :level="null" />');
        $this->assertSame('', trim($hidden));
    }

    public function test_phone_field_component_renders_country_dial_selector_and_hidden_input(): void
    {
        $html = Blade::render('<x-ui.phone-field name="telefono" value="+1 956 123 4567" />');

        $this->assertStringContainsString('País y LADA', $html);
        $this->assertStringContainsString('México (+52)', $html);
        $this->assertStringContainsString('Estados Unidos (+1)', $html);
        $this->assertStringContainsString('España (+34)', $html);
        $this->assertStringContainsString('type="hidden" name="telefono"', $html);
        $this->assertStringContainsString('9561234567', $html);
    }
}

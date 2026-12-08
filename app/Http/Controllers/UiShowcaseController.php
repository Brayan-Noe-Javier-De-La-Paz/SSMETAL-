<?php

namespace App\Http\Controllers;

use App\Support\Format;
use Illuminate\View\View;

/**
 * Muestra del sistema de diseño Glassmorphism (/ui).
 * Disponible únicamente en local y testing; no consulta base de datos.
 */
class UiShowcaseController extends Controller
{
    public function __invoke(): View
    {
        return view('ui.showcase', [
            'kpis' => $this->sampleKpis(),
            'slots' => $this->sampleTimeSlots(),
            'orders' => $this->sampleOrders(),
            'checklist' => $this->sampleChecklist(),
            'iconGroups' => config('ui_icons'),
        ]);
    }

    /** @return array<int, array<string, string|null>> */
    private function sampleKpis(): array
    {
        return [
            ['label' => 'Kg pendientes', 'value' => Format::kg(17235, 0), 'icon' => 'kpi.pending_kg', 'hint' => '70 partidas activas', 'trend' => null],
            ['label' => 'OTs en proceso', 'value' => Format::number(8), 'icon' => 'kpi.in_progress', 'hint' => '3 fusiones hoy', 'trend' => 'up'],
            ['label' => 'Cumplimiento a tiempo', 'value' => Format::percent(91), 'icon' => 'kpi.on_time', 'hint' => 'Semana '.Format::isoWeek(2026, 48), 'trend' => 'up'],
            ['label' => 'Compromisos en riesgo', 'value' => Format::number(2), 'icon' => 'kpi.at_risk', 'hint' => 'Entrega < 5 días', 'trend' => 'down'],
        ];
    }

    /** @return array<int, array<string, string>> */
    private function sampleTimeSlots(): array
    {
        return [
            ['range' => '08:00 – 10:30', 'label' => 'Franja Verde · Libre', 'variant' => 'ok', 'detail' => 'Disponible para programar carga en Horno A o B.'],
            ['range' => '11:00 – 13:30', 'label' => 'Franja Naranja · Proceso normal', 'variant' => 'ember', 'detail' => 'Horno B (500 kg) · Hierro Nodular · 10 pzas.'],
            ['range' => '14:00 – 18:00', 'label' => 'Franja Roja · Proceso muy tardado', 'variant' => 'bad', 'detail' => 'Fusión combinada H-1000 + H-500 · Muela 1,400 kg.'],
        ];
    }

    /** @return array<int, array<string, string|int>> */
    private function sampleOrders(): array
    {
        return [
            ['code' => 'SSMF-OTI-2026-00014', 'client' => 'Minera del Norte S.A.', 'product' => 'Muela trituradora 1400', 'material' => 'Aleación Especial', 'pieces' => 2, 'unitKg' => 700, 'totalKg' => 1400, 'furnaceStatus' => 'en_proceso', 'progress' => 65],
            ['code' => 'SFS-OTE-2026-00009', 'client' => 'Aceros Industriales', 'product' => 'Vaso verde código 2020', 'material' => 'Acero al Carbón', 'pieces' => 30, 'unitKg' => 50, 'totalKg' => 1500, 'furnaceStatus' => 'disponible', 'progress' => 33],
            ['code' => 'SSMF-PF-2026-00042', 'client' => 'Bombas del Bajío', 'product' => 'Carcasa impulsor #4', 'material' => 'Acero Inoxidable 316', 'pieces' => 12, 'unitKg' => 24.5, 'totalKg' => 294, 'furnaceStatus' => 'mantenimiento', 'progress' => 100],
        ];
    }

    /** @return array<int, array<string, string|int|null>> */
    private function sampleChecklist(): array
    {
        return [
            ['number' => 1, 'title' => 'Alta de pedido y requisitos', 'area' => 'Ventas / Comercial', 'status' => 'done', 'owner' => 'L. Gómez', 'date' => '18/11'],
            ['number' => 2, 'title' => 'Fabricación de modelo', 'area' => 'Fabricación / Almacén', 'status' => 'done', 'owner' => 'R. Díaz', 'date' => '19/11'],
            ['number' => 3, 'title' => 'Resguardo de modelo', 'area' => 'Almacén · Estante 4, Repisa 3', 'status' => 'done', 'owner' => 'M. Cruz', 'date' => '20/11', 'note' => 'Vaso verde código 2020'],
            ['number' => 4, 'title' => 'Liberación de modelo', 'area' => 'Calidad · Liberación de modelo', 'status' => 'done', 'owner' => 'A. Pérez', 'date' => '21/11'],
            ['number' => 5, 'title' => 'Hoja de proceso', 'area' => 'Ingeniería (alimentación / camisa / simulación)', 'status' => 'done', 'owner' => 'R. Díaz', 'date' => '22/11'],
            ['number' => 6, 'title' => 'Moldeo (tachado de piezas)', 'area' => 'Producción · Piso', 'status' => 'done', 'owner' => 'J. Ruiz', 'date' => '25/11'],
            ['number' => 7, 'title' => 'Preparado', 'area' => 'Producción · Piso', 'status' => 'done', 'owner' => 'J. Ruiz', 'date' => '26/11'],
            ['number' => 8, 'title' => 'Vaciado (fusiones por día y franja)', 'area' => 'Producción · Horno 1T + 500 kg', 'status' => 'active', 'owner' => 'C. Vera', 'date' => 'Hoy', 'note' => '15 de 30 piezas vaciadas'],
            ['number' => 9, 'title' => 'Desmoldeo / Corte', 'area' => 'Producción', 'status' => 'pending'],
            ['number' => 10, 'title' => 'Acabados', 'area' => 'Producción', 'status' => 'pending'],
            ['number' => 11, 'title' => 'Maquinado (opcional)', 'area' => 'Maquinados · Aplica: Sí', 'status' => 'pending'],
            ['number' => 12, 'title' => 'Inspección final y liberación de lote', 'area' => 'Calidad · Inspección final', 'status' => 'pending'],
            ['number' => 13, 'title' => 'Logística y envío', 'area' => 'Almacén / Embarque', 'status' => 'pending'],
        ];
    }
}

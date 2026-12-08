<?php

namespace App\Livewire\Production;

use App\Models\Furnace;
use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use App\Services\Melting\MeltCalculator;
use App\Services\Melting\MeltPlannerService;
use App\Services\Melting\WeeklyAgendaQuery;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.glass')]
#[Title('Armador de fusiones')]
class MeltingPlanner extends Component
{
    #[Url(as: 'semana', except: '')]
    public string $weekStart = '';

    #[Url(as: 'material', except: '')]
    public string $filterMaterialId = '';

    #[Url(as: 'carga', except: '')]
    public string $loadFamily = '';

    #[Url(as: 'vista', except: 'agenda')]
    public string $activeView = 'agenda';

    public string $candidateSearch = '';

    public string $meltDate = '';

    public string $startTime = '08:00';

    public string $endTime = '11:00';

    public string $slot = 'naranja';

    public string $materialId = '';

    /** @var array<int, int> */
    public array $selectedFurnaceIds = [];

    /** @var array<int, array{pedido_id: int, piezas: int, fecha_moldeo: string}> */
    public array $selectedItems = [];

    public string $notes = '';

    public string $warningMessage = '';

    public function mount(): void
    {
        abort_unless($this->currentUser()?->activo, 403);

        $today = CarbonImmutable::today();
        if ($this->weekStart === '' || ! strtotime($this->weekStart)) {
            $this->weekStart = $today->startOfWeek()->toDateString();
        } else {
            $this->weekStart = CarbonImmutable::parse($this->weekStart)->startOfWeek()->toDateString();
        }

        if ($this->meltDate === '') {
            $this->meltDate = $today->toDateString();
        }

        if (! in_array($this->activeView, ['agenda', 'armador'], true)) {
            $this->activeView = 'agenda';
        }
    }

    public function setActiveView(string $view): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        if (in_array($view, ['agenda', 'armador'], true)) {
            $this->activeView = $view;
        }
    }

    public function setLoadFamily(string $family): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $allowed = array_merge([''], array_keys(Material::loadGroupOptions()));
        $this->loadFamily = in_array($family, $allowed, true) ? $family : '';
    }

    public function previousWeek(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->weekStart = $this->monday()->subWeek()->toDateString();
    }

    public function currentWeek(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->weekStart = CarbonImmutable::today()->startOfWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        abort_unless($this->currentUser()?->activo, 403);
        $this->weekStart = $this->monday()->addWeek()->toDateString();
    }

    public function selectFreeSlot(string $date, string $start, string $end): void
    {
        abort_unless($this->currentUser()?->canOperate(), 403);

        $this->meltDate = $date;
        $this->startTime = $start;
        $this->endTime = $end;
        $this->activeView = 'armador';
        $this->dispatch('toast', type: 'info', message: "Horario {$start}–{$end} seleccionado para {$date}.");
    }

    public function toggleFurnace(int $furnaceId): void
    {
        abort_unless($this->currentUser()?->canOperate(), 403);

        if (in_array($furnaceId, $this->selectedFurnaceIds, true)) {
            $this->selectedFurnaceIds = array_values(array_diff($this->selectedFurnaceIds, [$furnaceId]));

            return;
        }

        $this->selectedFurnaceIds[] = $furnaceId;
    }

    public function addCandidate(int $orderId): void
    {
        abort_unless($this->currentUser()?->canOperate(), 403);

        if (isset($this->selectedItems[$orderId])) {
            return;
        }

        $order = Order::query()->with('material:id,familia_carga')->findOrFail($orderId);
        if (! $order->hasCompletedProcessSheet()) {
            $this->addError('partidas', "El pedido {$order->codigo} requiere Hoja de Proceso aprobada antes de planearse.");

            return;
        }

        if ($this->materialId !== '') {
            $selectedMaterial = Material::query()->find((int) $this->materialId, ['id', 'familia_carga']);
            $selectedFamily = $selectedMaterial?->familia_carga;
            $orderFamily = $order->material?->familia_carga;

            if ($selectedFamily !== null && $orderFamily !== null) {
                if ($selectedFamily !== $orderFamily) {
                    $this->addError('partidas', 'Planeación separa cargas de Hierro gris y Acero: no se pueden mezclar en una misma fusión.');

                    return;
                }
            } elseif ((int) $this->materialId !== (int) $order->material_id) {
                $this->addError('partidas', 'Solo puedes combinar pedidos del mismo material en una misma fusión.');

                return;
            }
        }

        $this->resetErrorBag('partidas');
        $this->materialId = (string) $order->material_id;
        if ($order->material?->familia_carga && $this->loadFamily === '') {
            $this->loadFamily = $order->material->familia_carga;
        }
        $this->selectedItems[$orderId] = [
            'pedido_id' => $order->id,
            'piezas' => max(1, (int) $order->cantidad_pendiente),
            'fecha_moldeo' => '',
        ];
    }

    public function removeCandidate(int $orderId): void
    {
        abort_unless($this->currentUser()?->canOperate(), 403);

        unset($this->selectedItems[$orderId]);
        if ($this->selectedItems === []) {
            $this->materialId = '';
        }
        $this->resetErrorBag(['partidas', 'capacidad', 'excepcion']);
    }

    public function clearBuilder(): void
    {
        abort_unless($this->currentUser()?->canOperate(), 403);

        $this->selectedFurnaceIds = [];
        $this->selectedItems = [];
        $this->materialId = '';
        $this->notes = '';
        $this->warningMessage = '';
        $this->resetErrorBag();
    }

    public function attemptSchedule(MeltPlannerService $service, MeltCalculator $calculator): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);
        $this->resetErrorBag();

        $evaluation = $this->currentEvaluation($calculator);
        if ($evaluation['over_capacity']) {
            $this->addError('capacidad', "La carga ({$evaluation['assigned_kg']} kg) excede la capacidad combinada ({$evaluation['capacity_total_kg']} kg).");

            return;
        }

        if ($evaluation['requires_confirmation'] && $this->selectedFurnaceIds !== [] && $this->selectedItems !== []) {
            $this->warningMessage = $this->buildWarningMessage($evaluation);
            $this->dispatch('open-modal', name: 'melt-exception-warning');

            return;
        }

        $this->persistSchedule($service, $user, false, null);
    }

    public function confirmAndSchedule(string $reason, MeltPlannerService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);

        $this->persistSchedule($service, $user, true, $reason);
    }

    public function changeMeltStatus(int $meltId, string $status, MeltPlannerService $service): void
    {
        $user = $this->currentUser();
        abort_unless($user && $user->canOperate(), 403);

        $service->updateStatus($meltId, $status, $user);
        $this->dispatch('toast', type: 'success', message: 'Estado de fusión actualizado.');
    }

    public function render(WeeklyAgendaQuery $agenda, MeltCalculator $calculator): View
    {
        abort_unless($this->currentUser()?->activo, 403);

        $filterMat = is_numeric($this->filterMaterialId) ? (int) $this->filterMaterialId : null;
        $builderMat = is_numeric($this->materialId) ? (int) $this->materialId : $filterMat;
        $family = $this->loadFamily !== '' ? $this->loadFamily : null;
        if ($family === null && is_numeric($this->materialId)) {
            $family = Material::query()->whereKey((int) $this->materialId)->value('familia_carga');
        }
        $candidateMatFilter = $family !== null ? null : $builderMat;

        $furnaces = Furnace::query()->orderBy('nombre')->get();
        $candidates = $agenda->pendingCandidates($candidateMatFilter, $this->candidateSearch, $family);
        $candidatesById = [];
        foreach ($candidates as $candidate) {
            $candidatesById[$candidate['order_id']] = $candidate;
        }

        $evaluation = $this->currentEvaluation($calculator);
        $suggestedSlot = $calculator->suggestSlot($this->startTime, $this->endTime, (float) $evaluation['assigned_kg']);

        return view('livewire.production.melting-planner', [
            'agenda' => $agenda->weekGrid($this->monday(), $filterMat, $family),
            'materials' => Material::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'loadGroupOptions' => Material::loadGroupOptions(),
            'furnaces' => $furnaces,
            'candidates' => $candidates,
            'candidatesById' => $candidatesById,
            'evaluation' => $evaluation,
            'suggestedSlot' => $suggestedSlot,
            'canOperate' => $this->currentUser()?->canOperate() ?? false,
        ]);
    }

    private function persistSchedule(MeltPlannerService $service, User $user, bool $confirmed, ?string $reason): void
    {
        $partidas = [];
        foreach ($this->selectedItems as $row) {
            $partidas[] = [
                'pedido_id' => (int) $row['pedido_id'],
                'piezas_programadas' => (int) ($row['piezas'] ?? 0),
                'fecha_moldeo' => $row['fecha_moldeo'] !== '' ? $row['fecha_moldeo'] : null,
            ];
        }

        try {
            $melt = $service->schedule([
                'fecha' => $this->meltDate,
                'hora_inicio' => $this->startTime,
                'hora_fin' => $this->endTime,
                'franja' => $this->slot,
                'material_id' => is_numeric($this->materialId) ? (int) $this->materialId : null,
                'horno_ids' => $this->selectedFurnaceIds,
                'partidas' => $partidas,
                'notas' => $this->notes !== '' ? $this->notes : null,
                'confirmar_excepcion' => $confirmed,
                'motivo_excepcion' => $reason,
            ], $user);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }

        $this->weekStart = CarbonImmutable::parse($melt->fecha)->startOfWeek()->toDateString();
        $this->clearBuilder();
        $this->activeView = 'agenda';
        $this->dispatch('toast', type: 'success', message: "Fusión {$melt->codigo} programada.");
    }

    /** @return array<string, int|float|bool> */
    private function currentEvaluation(MeltCalculator $calculator): array
    {
        $capacities = Furnace::query()
            ->whereIn('id', $this->selectedFurnaceIds)
            ->pluck('capacidad_kg')
            ->all();

        $unitWeights = Order::query()
            ->whereIn('id', array_keys($this->selectedItems))
            ->pluck('peso_unitario_kg', 'id');

        $items = [];
        foreach ($this->selectedItems as $orderId => $row) {
            $items[] = [
                'piezas' => (int) ($row['piezas'] ?? 0),
                'peso_unitario_kg' => (float) ($unitWeights[$orderId] ?? 0),
                'fecha_moldeo' => $row['fecha_moldeo'] ?? null,
            ];
        }

        return $calculator->evaluate($capacities, $items, $this->meltDate);
    }

    /** @param array<string, int|float|bool> $eval */
    private function buildWarningMessage(array $eval): string
    {
        $reasons = [];
        if ($eval['underloaded']) {
            $reasons[] = "Subcarga de horno: la fusión usa el {$eval['utilization_pct']} % de capacidad (recomendado mínimo {$eval['underload_threshold']} %).";
        }
        if ($eval['has_same_day_warning']) {
            $reasons[] = "Regla de moldeo: {$eval['same_day_count']} pedido(s) están marcados para moldearse el mismo día del vaciado ({$this->meltDate}).";
        }

        return implode(' ', $reasons).' Confirma únicamente si se trata de una urgencia autorizada.';
    }

    private function monday(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->weekStart)->startOfWeek();
    }

    private function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}

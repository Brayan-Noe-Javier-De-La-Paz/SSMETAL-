<?php

namespace App\Services\Floor;

use App\Models\AuditLog;
use App\Models\Melt;
use App\Models\MeltItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FloorCheckoffService
{
    public function __construct(private readonly ChecklistService $checklist) {}

    public function checkOffMolding(
        int $meltItemId,
        int $delta,
        User $user,
        bool $confirmSameDay = false,
        ?string $reason = null,
    ): MeltItem {
        abort_unless($user->canOperate(), 403);

        return DB::transaction(function () use ($meltItemId, $delta, $user, $confirmSameDay, $reason): MeltItem {
            $item = MeltItem::query()->with(['melt', 'order'])->lockForUpdate()->findOrFail($meltItemId);
            if ($item->melt->estado === 'cancelada') {
                throw ValidationException::withMessages([
                    'moldeo' => 'La fusión está cancelada y no admite registros.',
                ]);
            }

            $newMolded = (int) $item->piezas_moldeadas + $delta;
            if ($newMolded < 0 || $newMolded > (int) $item->piezas_programadas) {
                throw ValidationException::withMessages([
                    'moldeo' => "Las piezas moldeadas deben estar entre 0 y {$item->piezas_programadas}.",
                ]);
            }
            if ($newMolded < (int) $item->piezas_vaciadas) {
                throw ValidationException::withMessages([
                    'moldeo' => "No puedes reducir el moldeo por debajo de las {$item->piezas_vaciadas} pzas ya vaciadas.",
                ]);
            }

            $isSameDayPour = $delta > 0
                && $item->melt->fecha->isSameDay(today())
                && ! $item->alerta_mismo_dia;

            if ($isSameDayPour) {
                $trimmed = trim((string) $reason);
                if (! $confirmSameDay || $trimmed === '') {
                    throw ValidationException::withMessages([
                        'mismo_dia' => 'Esta partida se vacía hoy. Confirma bajo urgencia e indica el motivo para moldearla hoy.',
                    ]);
                }

                $item->alerta_mismo_dia = true;
                $item->motivo_mismo_dia = $trimmed;

                AuditLog::create([
                    'usuario_id' => $user->id,
                    'accion' => 'piso.moldeo_mismo_dia_confirmado',
                    'entidad' => 'fusion_partidas',
                    'entidad_id' => $item->id,
                    'detalles' => ['motivo' => $trimmed, 'fusion' => $item->melt->codigo],
                ]);
            }

            $item->piezas_moldeadas = $newMolded;
            $item->fecha_moldeo = $newMolded > 0 ? today()->toDateString() : null;
            $item->moldeado_en = $newMolded > 0 ? now() : null;
            $item->save();

            $stepStatus = match (true) {
                $newMolded >= (int) $item->piezas_programadas => 'completado',
                $newMolded > 0 => 'en_curso',
                default => 'pendiente',
            };
            $this->checklist->updateStep($item->pedido_id, 6, $stepStatus, $user);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'piso.moldeo_tachado',
                'entidad' => 'fusion_partidas',
                'entidad_id' => $item->id,
                'detalles' => [
                    'delta' => $delta,
                    'piezas_moldeadas' => $newMolded,
                    'piezas_programadas' => $item->piezas_programadas,
                ],
            ]);

            return $item->refresh();
        }, 3);
    }

    public function checkOffPouring(int $meltItemId, int $delta, User $user): MeltItem
    {
        abort_unless($user->canOperate(), 403);

        return DB::transaction(function () use ($meltItemId, $delta, $user): MeltItem {
            $item = MeltItem::query()->with('melt')->lockForUpdate()->findOrFail($meltItemId);
            $order = Order::query()->lockForUpdate()->findOrFail($item->pedido_id);

            if ($item->melt->estado === 'cancelada') {
                throw ValidationException::withMessages([
                    'vaciado' => 'La fusión está cancelada y no admite registros.',
                ]);
            }

            $newPoured = (int) $item->piezas_vaciadas + $delta;
            if ($newPoured < 0 || $newPoured > (int) $item->piezas_programadas) {
                throw ValidationException::withMessages([
                    'vaciado' => "Las piezas vaciadas deben estar entre 0 y {$item->piezas_programadas}.",
                ]);
            }

            if ($newPoured > (int) $item->piezas_moldeadas) {
                throw ValidationException::withMessages([
                    'vaciado' => "Solo hay {$item->piezas_moldeadas} pzas moldeadas en esta partida; tacha primero en Moldeo.",
                ]);
            }

            $item->piezas_vaciadas = $newPoured;
            $item->vaciado_en = $newPoured > 0 ? now() : null;
            $item->save();

            $newPending = max(0, min((int) $order->cantidad, (int) $order->cantidad_pendiente - $delta));
            $order->update([
                'cantidad_pendiente' => $newPending,
                'peso_por_fundir_kg' => round($newPending * (float) $order->peso_unitario_kg, 3),
            ]);

            $this->syncMeltStatus($item->melt, $newPoured);

            $stepStatus = match (true) {
                $newPending === 0 => 'completado',
                $newPoured > 0 => 'en_curso',
                default => 'pendiente',
            };
            $this->checklist->updateStep($order->id, 8, $stepStatus, $user);

            AuditLog::create([
                'usuario_id' => $user->id,
                'accion' => 'piso.vaciado_tachado',
                'entidad' => 'fusion_partidas',
                'entidad_id' => $item->id,
                'detalles' => [
                    'delta' => $delta,
                    'piezas_vaciadas' => $newPoured,
                    'pedido_pendiente' => $newPending,
                ],
            ]);

            return $item->refresh();
        }, 3);
    }

    private function syncMeltStatus(Melt $melt, int $latestPoured): void
    {
        $hasRemaining = MeltItem::query()
            ->where('fusion_id', $melt->id)
            ->whereColumn('piezas_vaciadas', '<', 'piezas_programadas')
            ->exists();

        if (! $hasRemaining) {
            $melt->update(['estado' => 'completada']);

            return;
        }

        if ($latestPoured > 0 && $melt->estado === 'programada') {
            $melt->update(['estado' => 'en_proceso']);
        }
    }
}

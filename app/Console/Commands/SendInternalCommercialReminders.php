<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\InternalCommercialDigestNotification;
use App\Support\Ui\FiscalAlerts;
use App\Support\Ui\PaymentAlerts;
use Illuminate\Console\Command;

/**
 * Envía recordatorios automáticos de pagos y renovación trimestral de Constancias Fiscales
 * EXCLUSIVAMENTE a usuarios internos autorizados (Ventas / Dirección). Prohibido notificar a clientes.
 */
class SendInternalCommercialReminders extends Command
{
    protected $signature = 'foundry:internal-reminders {--days=5 : Días de anticipación para pagos próximos a vencer}';

    protected $description = 'Envía recordatorios internos confidenciales de pagos y constancias fiscales sólo a Ventas y Dirección (nunca al cliente)';

    /** @var list<string> */
    private const INTERNAL_RECIPIENT_PROFILES = ['ventas', 'direccion', 'administrador', 'master'];

    public function handle(): int
    {
        $daysAhead = max(1, (int) $this->option('days'));
        $payments = PaymentAlerts::summary($daysAhead, 50);
        $fiscal = FiscalAlerts::summary(50);

        if ($payments['total_count'] === 0 && $fiscal['total_count'] === 0) {
            $this->info('Sin pagos ni constancias fiscales pendientes de recordatorio hoy.');

            return self::SUCCESS;
        }

        // Regla de negocio crítica: SOLO usuarios internos de la tabla `usuarios`, jamás registros de `clientes`.
        $recipients = User::query()
            ->where('activo', true)
            ->whereIn('perfil', self::INTERNAL_RECIPIENT_PROFILES)
            ->whereNotNull('correo')
            ->where('correo', '!=', '')
            ->get();

        if ($recipients->isEmpty()) {
            $this->warn('No hay usuarios internos de Ventas/Dirección con correo configurado.');

            return self::SUCCESS;
        }

        $notification = new InternalCommercialDigestNotification($payments['items'], $fiscal['items']);
        foreach ($recipients as $internalUser) {
            $internalUser->notify($notification);
        }

        AuditLog::create([
            'usuario_id' => $recipients->first()->id,
            'accion' => 'comercial.recordatorios_internos_enviados',
            'entidad' => 'usuarios',
            'entidad_id' => 0,
            'detalles' => [
                'destinatarios_internos' => $recipients->pluck('usuario')->all(),
                'pagos_alertados' => $payments['total_count'],
                'constancias_alertadas' => $fiscal['total_count'],
                'enviado_a_clientes' => false,
            ],
        ]);

        $this->info("Recordatorios internos enviados a {$recipients->count()} usuario(s) de Ventas/Dirección.");

        return self::SUCCESS;
    }
}


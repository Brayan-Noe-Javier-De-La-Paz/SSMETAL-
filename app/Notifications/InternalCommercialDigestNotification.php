<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\Order;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * Resumen interno exclusivo para Ventas y Dirección (jamás se envía a correos de clientes).
 */
class InternalCommercialDigestNotification extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Order>  $paymentOrders
     * @param  Collection<int, Client>  $fiscalClients
     */
    public function __construct(
        public readonly Collection $paymentOrders,
        public readonly Collection $fiscalClients,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('SSMF · SFS — Recordatorio interno de cobros y constancias fiscales')
            ->greeting('Aviso interno confidencial · Área Comercial')
            ->line('Este recordatorio es estrictamente interno para Ventas y Dirección. Ninguna notificación automática ha sido enviada a los clientes.');

        if ($this->paymentOrders->isNotEmpty()) {
            $mail->line('Pedidos con saldo pendiente próximo a vencer o vencido ('.$this->paymentOrders->count().'):');
            foreach ($this->paymentOrders->take(15) as $order) {
                $clientName = $order->purchaseOrder?->client?->nombre ?? 'Sin cliente';
                $due = Format::date($order->fecha_proximo_pago);
                $balance = Format::money($order->saldo_pendiente);
                $mail->line("• {$order->codigo} ({$clientName}) — Resta: {$balance} · Vence: {$due}");
            }
        }

        if ($this->fiscalClients->isNotEmpty()) {
            $mail->line('Clientes con Constancia de Situación Fiscal vencida o por renovar cada 3 meses ('.$this->fiscalClients->count().'):');
            foreach ($this->fiscalClients->take(15) as $client) {
                $status = $client->fiscalCertificateStatus() === 'vencida' ? 'Vencida' : 'Por vencer';
                $expires = Format::date($client->fiscalCertificateExpiresAt());
                $mail->line("• {$client->nombre} — {$status} ({$expires})");
            }
        }

        return $mail
            ->action('Abrir Progreso de pedidos', route('orders.progress.index'))
            ->line('Verifica el avance físico de las piezas antes de gestionar cualquier aviso de cobro con el cliente.');
    }
}


<?php

namespace App\Notifications;

use App\Mail\BrandedNotificationMail;
use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order, public string $status) {}

    public function via(object $notifiable): array
    {
        return str_ends_with((string) $notifiable->email, '@placeholder.local') ? ['database'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): BrandedNotificationMail
    {
        return (new BrandedNotificationMail(
            subjectLine: 'Status barang diperbarui — Jajanan Lotus',
            recipientName: $notifiable->name,
            headline: 'Status barang diperbarui',
            lines: [
                'Order ' . $this->order->order_number . ' sekarang berstatus: ' . OrderStatusService::label($this->status) . '.',
            ],
            actionText: 'Lihat Order',
            actionUrl: route('customer.orders.show', $this->order),
            category: 'Perjalanan happy mail',
            accent: 'lavender',
            details: ['Nomor pesanan'=>$this->order->order_number,'Batch'=>$this->order->batch?->code ?? 'Pesanan PO / Ready Stock','Status'=>OrderStatusService::label($this->status)],
        ))->to($notifiable->email, $notifiable->name);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => in_array($this->status, ['arrived_indo','arrived_gbu']) ? 'Barangmu sudah sampai' : 'Kabar perjalanan barangmu',
            'message' => ($this->order->batch?->code ? 'Batch '.$this->order->batch->code : 'Pesanan '.$this->order->order_number).' — '.OrderStatusService::label($this->status),
            'order_id' => $this->order->id,
            'status' => $this->status,
            'label' => OrderStatusService::label($this->status),
        ];
    }
}

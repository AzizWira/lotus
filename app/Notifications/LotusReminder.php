<?php

namespace App\Notifications;

use App\Mail\BrandedNotificationMail;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LotusReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice, public string $kind, public int $months = 0)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return str_ends_with((string) $notifiable->email, '@placeholder.local') ? ['database'] : ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $message = match ($this->kind) {
            'h1' => 'Tagihanmu masih belum lunas. Harap segera melakukan pembayaran.',
            'overdue' => "Tagihanmu sudah melewati deadline {$this->months} bulan. Harap segera melakukan pembayaran beserta denda.",
            'shipping' => 'Barangmu belum di-checkout. Jangan lupa checkout Shopee!',
            default => 'Ada pembaruan pada pesananmu.',
        };

        return ['title' => 'Pengingat Jajanan Lotus', 'message' => $message, 'invoice_id' => $this->invoice->id, 'reminder_key' => $this->kind.'-'.$this->months];
    }

    public function toMail(object $notifiable): BrandedNotificationMail
    {
        $data = $this->toArray($notifiable);
        return (new BrandedNotificationMail(
            subjectLine: $data['title'], recipientName: $notifiable->name, headline: $data['title'],
            lines: [$data['message']], actionText: 'Lihat Tagihan',
            actionUrl: route('customer.invoices.show', $this->invoice), category: 'Pengingat',
        ))->to($notifiable->email, $notifiable->name);
    }
}

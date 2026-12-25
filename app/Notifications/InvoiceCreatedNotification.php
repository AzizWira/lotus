<?php

namespace App\Notifications;

use App\Mail\BrandedNotificationMail;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class InvoiceCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return str_ends_with((string) $notifiable->email, '@placeholder.local') ? ['database'] : ['mail', 'database'];
    }

    public function toMail(object $notifiable): BrandedNotificationMail
    {
        $kind = $this->invoice->payment_stage === 2 ? 'Payment 2' : 'Tagihan baru';
        $lines = ['Tagihan untuk wishlist-mu sudah siap. Periksa rincian dan batas pembayaran berikut sebelum melakukan transfer.'];

        if ($this->invoice->payment_stage === 2 && $this->invoice->notes) {
            $lines[] = $this->invoice->notes;
        }

        return (new BrandedNotificationMail(
            subjectLine: 'Tagihan baru — Jajanan Lotus',
            recipientName: $notifiable->name,
            headline: $kind,
            lines: $lines,
            actionText: 'Lihat Tagihan',
            actionUrl: route('customer.invoices.show', $this->invoice),
            category: 'Tagihan baru',
            accent: 'lavender',
            details: ['Nomor tagihan'=>$this->invoice->invoice_number,'Nominal'=>'Rp'.number_format($this->invoice->amount,0,',','.'),'Batas pembayaran'=>$this->invoice->deadline_at?->translatedFormat('d F Y, H.i') ?? 'Belum ditentukan'],
        ))->to($notifiable->email, $notifiable->name);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->invoice->payment_stage === 2 ? 'Tagihan Payment 2' : 'Tagihan baru',
            'message' => $this->invoice->payment_stage === 2
                ? 'Tagihan tax, pengiriman internasional, atau biaya terkait sudah tersedia. Lihat rinciannya di akunmu.'
                : 'Tagihan '.$this->invoice->invoice_number.' sudah tersedia.',
            'invoice_id' => $this->invoice->id,
            'amount' => $this->invoice->amount,
        ];
    }
}

<?php

namespace App\Notifications;

use App\Mail\BrandedNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PasswordResetCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): BrandedNotificationMail
    {
        return (new BrandedNotificationMail(
            subjectLine: 'Password berhasil diubah — Jajanan Lotus',
            recipientName: $notifiable->name,
            headline: 'Password berhasil diubah',
            lines: [
                'Password akun Jajanan Lotus kamu sudah berhasil diperbarui.',
            ],
            actionText: 'Masuk ke Jajanan Lotus',
            actionUrl: route('login'),
            footnote: 'Jika bukan kamu yang melakukan perubahan ini, segera hubungi pengelola Jajanan Lotus.',
            category: 'Keamanan akun',
            accent: 'sage',
        ))->to($notifiable->email, $notifiable->name);
    }
}

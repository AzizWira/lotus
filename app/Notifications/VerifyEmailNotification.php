<?php

namespace App\Notifications;

use App\Mail\BrandedNotificationMail;
use Illuminate\Auth\Notifications\VerifyEmail;

class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): BrandedNotificationMail
    {
        return (new BrandedNotificationMail(
            subjectLine: 'Verifikasi email — Jajanan Lotus',
            recipientName: $notifiable->name,
            headline: 'Verifikasi emailmu',
            lines: [
                'Verifikasi email ini agar kamu dapat menggunakan dashboard, checkout, melihat tagihan, dan mengelola order dengan aman.',
                'Tautan ini berlaku selama ' . config('auth.verification.expire', 60) . ' menit dan hanya digunakan untuk memverifikasi email akunmu.',
            ],
            actionText: 'Verifikasi Email',
            actionUrl: $this->verificationUrl($notifiable),
            footnote: 'Jika kamu tidak membuat akun Jajanan Lotus, abaikan email ini.',
            category: 'Selamat datang',
            accent: 'lavender',
        ))->to($notifiable->email, $notifiable->name);
    }
}

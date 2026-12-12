<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetLinkNotification extends Notification
{
    public function __construct(
        public string $token,
        public string $email,
        public int $expires,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tautan Reset Kata Sandi')
            ->line('Kami menerima permintaan untuk mereset kata sandi akun Anda.')
            ->action('Reset Kata Sandi', route('password.reset', [
                'token' => $this->token,
                'email' => $this->email,
            ]))
            ->line("Tautan ini berlaku selama {$this->expires} menit.")
            ->line('Jika Anda tidak meminta reset kata sandi, abaikan email ini.');
    }
}

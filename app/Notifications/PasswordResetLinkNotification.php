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
            ->view('email.password-reset', [
                'logoUrl' => asset('/diklat_template/logo_sistem/icon_baru.png'),
                'resetUrl' => route('password.reset', [
                    'token' => $this->token,
                    'email' => $this->email,
                ]),
                'expires' => $this->expires,
            ]);
    }
}

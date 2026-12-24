<?php

namespace App\Notifications;

use App\Enums\MemberRole;
use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public string $token,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = $this->invitation->role === MemberRole::Finance ? 'Finance' : 'Personel';

        return (new MailMessage)
            ->subject('Undangan bergabung ke '.$this->invitation->management->name.' di uturn')
            ->line("Anda diundang bergabung ke {$this->invitation->management->name} sebagai {$role}.")
            ->line('Tautan undangan ini berlaku 48 jam. Setelah Anda menerima, manajer akan meninjau permintaan bergabung Anda.')
            ->action('Terima Undangan', route('invitations.show', $this->token))
            ->line('Jika Anda tidak mengenal pengirim undangan ini, abaikan email ini.');
    }
}

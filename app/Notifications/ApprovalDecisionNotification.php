<?php

namespace App\Notifications;

use App\Models\ManagementMember;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ManagementMember $member,
        public bool $approved,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $management = $this->member->management->name;

        if ($this->approved) {
            return (new MailMessage)
                ->subject("Permintaan bergabung ke {$management} disetujui")
                ->line("Manajer {$management} menyetujui permintaan bergabung Anda.")
                ->action('Masuk ke uturn', route('login'));
        }

        return (new MailMessage)
            ->subject("Permintaan bergabung ke {$management} ditolak")
            ->line("Manajer {$management} menolak permintaan bergabung Anda.")
            ->line('Hubungi manajer bila Anda merasa ini keliru.');
    }
}

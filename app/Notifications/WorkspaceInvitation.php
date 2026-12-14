<?php

namespace App\Notifications;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Invitation email. The link is the normal password-reset page, so the invitee sets their own
 * password and an administrator never knows it.
 */
class WorkspaceInvitation extends Notification
{
    public function __construct(
        private readonly string $token,
        private readonly Workspace $workspace,
        private readonly WorkspaceRole $role,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        $hours = intdiv((int) config('auth.passwords.users.expire'), 60);

        return (new MailMessage)
            ->subject('Jemputan ke '.config('app.name').' ('.$this->workspace->name.')')
            ->greeting('Salam '.$notifiable->name.',')
            ->line('Anda dijemput menggunakan '.config('app.name').' di ruang kerja '.$this->workspace->name.' sebagai '.$this->role->label().'.')
            ->action('Tetapkan kata laluan', $url)
            ->line('Pautan ini sah selama '.$hours.' jam. Selepas itu, minta pentadbir menghantar jemputan baharu.')
            ->line('Jika anda tidak menjangkakan emel ini, abaikan sahaja.')
            ->salutation('Terima kasih, '.config('app.name'));
    }
}

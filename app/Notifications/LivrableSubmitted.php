<?php

namespace App\Notifications;

use App\Models\Livrable;
use App\Notifications\Concerns\UsesNotificationPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LivrableSubmitted extends Notification
{
    use Queueable, UsesNotificationPreference;

    public function __construct(public Livrable $livrable)
    {
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouveau livrable soumis - CRSN Tasks')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line($this->livrable->user->name.' a soumis un livrable pour la tâche « '.$this->livrable->task->titre.' ».')
            ->line('Type de livrable : '.($this->livrable->type_livrable === 'commentaire' ? 'Commentaire' : 'Fichier'))
            ->action('Consulter le livrable', route('livrables.show', $this->livrable))
            ->salutation("Cordialement,\nL'équipe CRSN Tasks");
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "Bonjour {$notifiable->name}, {$this->livrable->user->name} a soumis un livrable ("
            .($this->livrable->type_livrable === 'commentaire' ? 'commentaire' : 'fichier')
            .") pour la tâche « {$this->livrable->task->titre} ». Consultez-le : "
            .route('livrables.show', $this->livrable);
    }
}

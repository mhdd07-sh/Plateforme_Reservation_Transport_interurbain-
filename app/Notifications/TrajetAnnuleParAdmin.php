<?php

namespace App\Notifications;

use App\Models\Trajet;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail envoyé au transporteur quand l'ADMINISTRATEUR annule l'un de ses trajets. */
class TrajetAnnuleParAdmin extends Notification
{
    public function __construct(
        public readonly Trajet $trajet,
        public readonly int $remboursees,
        public readonly int $liberees,
        public readonly ?string $motif = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Trajet annulé : {$this->trajet->ville_depart} → {$this->trajet->ville_arrivee}")
            ->markdown('emails.transporteur-trajet-annule', [
                'nom' => $notifiable->name,
                'trajet' => $this->trajet,
                'remboursees' => $this->remboursees,
                'liberees' => $this->liberees,
                'motif' => $this->motif,
                'url' => route('transporteur.trajets.index'),
                'support' => config('transport.support.telephone'),
            ]);
    }
}
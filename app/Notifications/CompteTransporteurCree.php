<?php

namespace App\Notifications;

use App\Models\Transporteur;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail envoyé à un transporteur dont le compte vient d'être créé par l'administrateur :
 * il contient son identifiant et son mot de passe PROVISOIRE (à changer dès la première connexion).
 *
 * Cette notification n'est volontairement pas mise en file d'attente : le mot de passe ne doit pas
 * être conservé dans une table de jobs.
 */
class CompteTransporteurCree extends Notification
{
    public function __construct(
        public readonly Transporteur $transporteur,
        public readonly string $motDePasse,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $transporteur = $this->transporteur->loadMissing('user');

        return (new MailMessage)
            ->subject('Votre compte ' . config('app.name') . ' a été créé')
            ->markdown('emails.compte-transporteur-cree', [
                'transporteur' => $transporteur,
                'motDePasse' => $this->motDePasse,
                'valide' => $transporteur->estValide(),
                'url' => route('login'),
            ]);
    }
}
<?php

namespace App\Notifications;

use App\Models\Transporteur;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail envoyé à un transporteur quand l'administrateur change le statut de son compte.
 * Événements : valide, refuse, suspendu, reactive.
 */
class StatutTransporteurChange extends Notification
{
    public const SUJETS = [
        'valide' => 'Votre compte transporteur est validé',
        'refuse' => "Votre demande d'inscription n'a pas été retenue",
        'suspendu' => 'Votre compte transporteur est suspendu',
        'reactive' => 'Votre compte transporteur est réactivé',
    ];

    public function __construct(
        public readonly Transporteur $transporteur,
        public readonly string $evenement,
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
            ->subject(self::SUJETS[$this->evenement] ?? 'Mise à jour de votre compte transporteur')
            ->markdown('emails.transporteur-statut', [
                'transporteur' => $transporteur,
                'evenement' => $this->evenement,
                'url' => route('transporteur.dashboard'),
                'support' => config('transport.support.telephone'),
            ]);
    }
}
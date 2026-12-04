<?php

namespace App\Notifications;

use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail envoyé au TRANSPORTEUR quand une réservation est confirmée sur l'un de ses trajets,
 * ou quand un voyageur l'annule. Événements : confirmee, annulee.
 */
class ReservationPourTransporteur extends Notification
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $evenement,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing(['trajet.vehicule', 'user', 'sieges']);
        $trajet = $reservation->trajet;
        $ligne = "{$trajet->ville_depart} → {$trajet->ville_arrivee}";

        return (new MailMessage)
            ->subject(match (true) {
                $this->evenement === 'confirmee' && $reservation->vehicule_entier => "Véhicule entier réservé : {$ligne}",
                $this->evenement === 'confirmee' => "Nouvelle réservation : {$ligne}",
                default => "Réservation annulée : {$ligne}",
    })
            ->markdown('emails.transporteur-reservation', [
                'nom' => $notifiable->name,
                'reservation' => $reservation,
                'trajet' => $trajet,
                'passager' => $reservation->user,
                'evenement' => $this->evenement,
                'sieges' => $reservation->sieges->pluck('numero')->sort()->implode(', '),
                'moyen' => Paiement::libelleMoyen($reservation->operateur_paiement),
                'placesRestantes' => $trajet->placesDisponibles(),
                'url' => route('transporteur.trajets.show', $trajet),
            ]);
    }
}
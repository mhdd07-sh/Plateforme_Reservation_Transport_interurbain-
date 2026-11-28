<?php

namespace App\Notifications;

use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail envoyé au voyageur quand sa réservation est annulée (par lui, ou parce que le trajet est annulé). */
class ReservationAnnulee extends Notification
{
    public function __construct(
        public readonly Reservation $reservation,
        public readonly bool $remboursee,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing(['trajet.transporteur', 'user']);

        return (new MailMessage)
            ->subject("Réservation {$reservation->reference} annulée")
            ->markdown('emails.reservation-annulee', [
                'reservation' => $reservation,
                'trajet' => $reservation->trajet,
                'remboursee' => $this->remboursee,
                'moyen' => Paiement::libelleMoyen($reservation->operateur_paiement),
                'url' => route('voyageur.reservations.show', $reservation),
                'urlRecherche' => route('trajets.index'),
            ]);
    }
}
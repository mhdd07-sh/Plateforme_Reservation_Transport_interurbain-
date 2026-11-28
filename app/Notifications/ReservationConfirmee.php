<?php

namespace App\Notifications;

use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail envoyé au voyageur quand son paiement est validé : billet confirmé. */
class ReservationConfirmee extends Notification
{
    public function __construct(public readonly Reservation $reservation)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reservation = $this->reservation->loadMissing(['trajet.transporteur', 'sieges', 'user']);

        return (new MailMessage)
            ->subject("Votre billet {$reservation->reference} est confirmé")
            ->markdown('emails.reservation-confirmee', [
                'reservation' => $reservation,
                'trajet' => $reservation->trajet,
                'compagnie' => $reservation->trajet->transporteur->nom_compagnie ?? 'Transporteur',
                'sieges' => $reservation->sieges->pluck('numero')->sort()->implode(', '),
                'moyen' => Paiement::libelleMoyen($reservation->operateur_paiement),
                'url' => route('voyageur.reservations.show', $reservation),
            ]);
    }
}
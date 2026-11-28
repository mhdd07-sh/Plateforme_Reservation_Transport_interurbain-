<?php

namespace App\Services;

use App\Exceptions\AnnulationImpossibleException;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Notifications\ReservationAnnulee;
use App\Services\Paiement\PaiementServiceInterface;
use Illuminate\Support\Facades\DB;
use App\Notifications\ReservationPourTransporteur;

/**
 * Annulations avec remboursement (séquence 6.2 du rapport).
 * Tout se fait dans une transaction : si un remboursement échoue, rien n'est annulé.
 * Les e-mails ne partent qu'après la validation de la transaction.
 */
class AnnulationService
{
    public function __construct(private readonly PaiementServiceInterface $paiements)
    {
    }

    /**
     * Annulation, par le voyageur, d'une réservation confirmée.
     * Possible jusqu'à Reservation::DELAI_ANNULATION_HEURES avant le départ ; remboursement intégral.
     *
     * @throws AnnulationImpossibleException
     */
    public function annulerReservation(Reservation $reservation): void
    {
        $remboursee = DB::transaction(function () use ($reservation) {
            // Verrou : empêche deux annulations simultanées de la même réservation (double remboursement).
            $verrouillee = Reservation::with('trajet')->lockForUpdate()->findOrFail($reservation->id);

            if ($verrouillee->statut !== Reservation::STATUT_CONFIRMEE) {
                throw new AnnulationImpossibleException('Seule une réservation confirmée peut être annulée.');
            }

            if (! $verrouillee->peutEtreAnnulee()) {
                throw new AnnulationImpossibleException(
                    "L'annulation n'est plus possible : le départ est dans moins de " . Reservation::DELAI_ANNULATION_HEURES . ' heures.'
                );
            }

            $remboursee = $this->rembourser($verrouillee);
            $verrouillee->annuler('Annulation à la demande du voyageur');

            return $remboursee;
        });

        $reservation->refresh();
        $this->notifier($reservation, $remboursee);
        $this->notifierTransporteur($reservation);
    }

    /** Prévient le transporteur qu'un voyageur a annulé (places de nouveau disponibles). */
    private function notifierTransporteur(Reservation $reservation): void
    {
        rescue(function () use ($reservation) {
            $reservation->loadMissing('trajet.transporteur.user');
            $reservation->trajet->transporteur->user->notify(new ReservationPourTransporteur($reservation, 'annulee'));
        }, report: true);
    }

    /**
     * Annulation d'un trajet publié (par le transporteur ou l'administrateur) :
     * les réservations confirmées sont remboursées, les retenues en attente sont libérées.
     *
     * @return array{remboursees: int, liberees: int}
     *
     * @throws AnnulationImpossibleException
     */
    public function annulerTrajet(Trajet $trajet, ?string $motif = null): array
    {
        $resultat = DB::transaction(function () use ($trajet, $motif) {
            $trajet = Trajet::lockForUpdate()->findOrFail($trajet->id);

            if ($trajet->statut !== Trajet::STATUT_PUBLIE) {
                throw new AnnulationImpossibleException('Seul un trajet publié peut être annulé.');
            }

            if ($trajet->depart_le->isPast()) {
                throw new AnnulationImpossibleException('Ce trajet est déjà parti : il ne peut plus être annulé.');
            }

            $raison = $motif ?: 'Trajet annulé par le transporteur';
            $bilan = ['remboursees' => 0, 'liberees' => 0];
            $aNotifier = [];

            $reservations = $trajet->reservations()
                ->whereIn('statut', [Reservation::STATUT_EN_ATTENTE, Reservation::STATUT_CONFIRMEE])
                ->lockForUpdate()
                ->get();

            foreach ($reservations as $reservation) {
                $remboursee = false;

                if ($reservation->statut === Reservation::STATUT_CONFIRMEE) {
                    $remboursee = $this->rembourser($reservation);
                    $bilan['remboursees']++;
                } else {
                    $bilan['liberees']++;
                }

                $reservation->annuler($raison);
                $aNotifier[] = [$reservation, $remboursee];
            }

            $trajet->update([
                'statut' => Trajet::STATUT_ANNULE,
                'motif_annulation' => $motif,
            ]);

            return ['bilan' => $bilan, 'a_notifier' => $aNotifier];
        });

        foreach ($resultat['a_notifier'] as [$reservation, $remboursee]) {
            $this->notifier($reservation, $remboursee);
        }

        return $resultat['bilan'];
    }

    /**
     * Rembourse le dernier paiement réussi de la réservation (s'il existe).
     *
     * @return bool true si un remboursement a été effectué
     */
    private function rembourser(Reservation $reservation): bool
    {
        $paiement = $reservation->paiements()
            ->where('statut_paiement', Paiement::STATUT_REUSSI)
            ->latest('id')
            ->first();

        if (! $paiement) {
            return false;
        }

        $resultat = $this->paiements->rembourser($paiement);

        if (! $resultat->succes) {
            throw new AnnulationImpossibleException('Le remboursement a échoué : ' . $resultat->message);
        }

        return true;
    }

    /** Un échec d'envoi d'e-mail ne doit jamais faire échouer l'annulation : il est seulement journalisé. */
    private function notifier(Reservation $reservation, bool $remboursee): void
    {
        rescue(
            fn () => $reservation->user->notify(new ReservationAnnulee($reservation, $remboursee)),
            report: true
        );
    }
}
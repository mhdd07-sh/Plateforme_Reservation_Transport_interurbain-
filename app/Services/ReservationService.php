<?php

namespace App\Services;

use App\Exceptions\ReservationImpossibleException;
use App\Models\Reservation;
use App\Models\Siege;
use App\Models\Trajet;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public const MAX_SIEGES_PAR_RESERVATION = 5;

    public const MAX_RESERVATIONS_EN_ATTENTE = 3;

    /**
     * Retient des sièges pour un voyageur et crée la réservation « en_attente ».
     *
     * Protection contre la double réservation, en trois niveaux :
     *  1. verrou (SELECT ... FOR UPDATE) sur la ligne du trajet : les réservations d'un même
     *     trajet sont traitées l'une après l'autre ;
     *  2. vérification que les sièges ne sont pas déjà retenus ;
     *  3. contrainte UNIQUE (trajet_id, siege_id) en base, en dernier recours.
     *
     * @param  int[]  $siegeIds
     * @throws ReservationImpossibleException
     */
    public function reserver(User $voyageur, Trajet $trajet, array $siegeIds): Reservation
    {
        $siegeIds = array_values(array_unique(array_map('intval', $siegeIds)));

        if (! $voyageur->estVoyageur()) {
            throw new ReservationImpossibleException('Seuls les voyageurs peuvent réserver.');
        }

        if ($siegeIds === [] || count($siegeIds) > self::MAX_SIEGES_PAR_RESERVATION) {
            throw new ReservationImpossibleException(
                'Choisissez entre 1 et ' . self::MAX_SIEGES_PAR_RESERVATION . ' sièges.'
            );
        }

        try {
            return DB::transaction(function () use ($voyageur, $trajet, $siegeIds) {
                // 1. Verrou sur le trajet (et libération des retenues expirées).
                $trajet = $this->verrouillerTrajet($trajet);

                // Un véhicule entier réservé (ou en cours de paiement) ferme le trajet aux autres voyageurs.
                if ($trajet->aReservationVehiculeEntierActive()) {
                    throw new ReservationImpossibleException(
                        'Ce trajet est entièrement réservé : le véhicule a été privatisé par un autre voyageur.'
                    );
                }

                // Les sièges doivent appartenir au véhicule du trajet.
                $valides = Siege::where('vehicule_id', $trajet->vehicule_id)->whereIn('id', $siegeIds)->count();

                if ($valides !== count($siegeIds)) {
                    throw new ReservationImpossibleException('Un des sièges choisis est invalide.');
                }

                // 2. Aucun siège ne doit déjà être retenu.
                $dejaPris = DB::table('reservation_siege')
                    ->where('trajet_id', $trajet->id)
                    ->whereIn('siege_id', $siegeIds)
                    ->exists();

                if ($dejaPris) {
                    throw new ReservationImpossibleException(
                        "Désolé, un des sièges choisis vient d'être réservé. Veuillez en choisir un autre."
                    );
                }

                $this->verifierLimiteEnAttente($voyageur);

                $reservation = Reservation::create([
                    'user_id' => $voyageur->id,
                    'trajet_id' => $trajet->id,
                    'nombre_places' => count($siegeIds),
                    'montant_total' => count($siegeIds) * $trajet->prix_unitaire,
                ]);

                $reservation->attacherSieges($siegeIds);

                return $reservation;
            });
        } catch (UniqueConstraintViolationException) {
            // 3. Filet de sécurité : la contrainte unique a refusé un doublon.
            throw new ReservationImpossibleException(
                "Désolé, un des sièges choisis vient d'être réservé. Veuillez en choisir un autre."
            );
        }
    }

    /**
     * Réserve TOUT le véhicule d'un trajet pour un voyage de groupe ou d'entreprise.
     * Tous les sièges sont retenus d'un coup (même invariant que pour une réservation classique),
     * le montant est le prix du véhicule entier, et le trajet n'est plus réservable par personne d'autre.
     *
     * @param  array{entreprise: string, nombre_passagers: int|string, motif_deplacement?: ?string}  $donnees
     * @throws ReservationImpossibleException
     */
    public function reserverVehiculeEntier(User $voyageur, Trajet $trajet, array $donnees): Reservation
    {
        if (! $voyageur->estVoyageur()) {
            throw new ReservationImpossibleException('Seuls les voyageurs peuvent réserver.');
        }

        $entreprise = trim((string) ($donnees['entreprise'] ?? ''));

        if ($entreprise === '') {
            throw new ReservationImpossibleException("Indiquez le nom de l'entreprise ou de l'organisation.");
        }

        try {
            return DB::transaction(function () use ($voyageur, $trajet, $donnees, $entreprise) {
                $trajet = $this->verrouillerTrajet($trajet);

                if (! $trajet->vehicule_entier_autorise) {
                    throw new ReservationImpossibleException(
                        "Le transporteur n'autorise pas la réservation du véhicule entier pour ce trajet."
                    );
                }

                $siegeIds = Siege::where('vehicule_id', $trajet->vehicule_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
                $capacite = count($siegeIds);
                $passagers = (int) ($donnees['nombre_passagers'] ?? 0);

                if ($capacite === 0 || $passagers < 1 || $passagers > $capacite) {
                    throw new ReservationImpossibleException(
                        "Indiquez un nombre de passagers compris entre 1 et {$capacite}."
                    );
                }

                // Aucune place ne doit déjà être retenue sur ce trajet.
                $dejaPris = DB::table('reservation_siege')->where('trajet_id', $trajet->id)->exists();

                if ($dejaPris) {
                    throw new ReservationImpossibleException(
                        'Des places sont déjà réservées sur ce trajet : le véhicule ne peut plus être réservé en entier.'
                    );
                }

                $this->verifierLimiteEnAttente($voyageur);

                $reservation = Reservation::create([
                    'user_id' => $voyageur->id,
                    'trajet_id' => $trajet->id,
                    'nombre_places' => $capacite,
                    'vehicule_entier' => true,
                    'entreprise' => $entreprise,
                    'nombre_passagers' => $passagers,
                    'motif_deplacement' => ($donnees['motif_deplacement'] ?? null) ?: null,
                    'montant_total' => $trajet->prixVehiculeEntier(),
                ]);

                $reservation->attacherSieges($siegeIds);

                return $reservation;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ReservationImpossibleException(
                'Des places viennent d\'être réservées sur ce trajet : le véhicule ne peut plus être réservé en entier.'
            );
        }
    }

    /** Verrou sur le trajet, contrôle de disponibilité et libération des retenues expirées. */
    private function verrouillerTrajet(Trajet $trajet): Trajet
    {
        $trajet = Trajet::query()->with(['transporteur', 'vehicule'])->lockForUpdate()->findOrFail($trajet->id);

        if (! $trajet->estReservable()) {
            throw new ReservationImpossibleException("Ce trajet n'est plus disponible à la réservation.");
        }

        // Libère les retenues expirées de ce trajet (sans dépendre du planificateur).
        Reservation::enAttenteExpirees()->where('trajet_id', $trajet->id)->get()->each->expirer();

        return $trajet;
    }

    /** Limite anti-accaparement : pas plus de N retenues non payées à la fois. */
    private function verifierLimiteEnAttente(User $voyageur): void
    {
        $enAttente = Reservation::where('user_id', $voyageur->id)
            ->where('statut', Reservation::STATUT_EN_ATTENTE)
            ->where('expire_at', '>', now())
            ->count();

        if ($enAttente >= self::MAX_RESERVATIONS_EN_ATTENTE) {
            throw new ReservationImpossibleException(
                'Vous avez déjà ' . self::MAX_RESERVATIONS_EN_ATTENTE
                . ' réservations en attente de paiement. Payez-les ou abandonnez-en une.'
            );
        }
    }
}
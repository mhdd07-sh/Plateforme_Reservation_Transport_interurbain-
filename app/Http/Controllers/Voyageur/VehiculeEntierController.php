<?php

namespace App\Http\Controllers\Voyageur;

use App\Exceptions\ReservationImpossibleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Voyageur\VehiculeEntierRequest;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Réservation d'un véhicule entier : voyage de groupe, séminaire, déplacement d'entreprise. */
class VehiculeEntierController extends Controller
{
    /** Formulaire : entreprise, nombre de passagers, motif. */
    public function create(Trajet $trajet): View|RedirectResponse
    {
        $trajet->load(['vehicule', 'transporteur']);

        abort_unless($trajet->estReservable(), 404);

        if (! $trajet->vehiculeEntierDisponible()) {
            return redirect()
                ->route('trajets.show', $trajet)
                ->with('erreur', $this->messageIndisponible($trajet));
        }

        return view('voyageur.vehicule-entier.create', [
            'trajet' => $trajet,
            'prix' => $trajet->prixVehiculeEntier(),
        ]);
    }

    /** Retient tous les sièges, puis envoie vers le paiement (une seule transaction pour toute l'entreprise). */
    public function store(VehiculeEntierRequest $request, Trajet $trajet, ReservationService $service): RedirectResponse
    {
        try {
            $reservation = $service->reserverVehiculeEntier($request->user(), $trajet, $request->validated());
        } catch (ReservationImpossibleException $e) {
            return redirect()->route('trajets.show', $trajet)->with('erreur', $e->getMessage());
        }

        return redirect()
            ->route('voyageur.paiement.create', $reservation)
            ->with('succes', 'Le véhicule est réservé pour vous pendant ' . Reservation::DELAI_EXPIRATION_MINUTES . ' minutes : réglez pour confirmer.');
    }

    private function messageIndisponible(Trajet $trajet): string
    {
        return $trajet->vehicule_entier_autorise
            ? 'Des places sont déjà réservées sur ce trajet : le véhicule ne peut plus être réservé en entier.'
            : "Le transporteur n'autorise pas la réservation du véhicule entier pour ce trajet.";
    }
}
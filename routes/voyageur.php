<?php

use App\Http\Controllers\Voyageur\DashboardController;
use App\Http\Controllers\Voyageur\PaiementController;
use App\Http\Controllers\Voyageur\ReservationController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Voyageur\VehiculeEntierController;

Route::middleware(['auth','verified', 'role:voyageur'])
    ->prefix('voyageur')
    ->name('voyageur.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');

        Route::post('trajets/{trajet}/reserver', [ReservationController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('reservations.store');

                // Réservation du véhicule entier (voyage de groupe ou d'entreprise)
        Route::get('trajets/{trajet}/vehicule-entier', [VehiculeEntierController::class, 'create'])
            ->whereNumber('trajet')
            ->name('vehicule-entier.create');
        Route::post('trajets/{trajet}/vehicule-entier', [VehiculeEntierController::class, 'store'])
            ->whereNumber('trajet')
            ->middleware('throttle:10,1')
            ->name('vehicule-entier.store');
            

        Route::post('reservations/{reservation}/abandonner', [ReservationController::class, 'abandonner'])
            ->name('reservations.abandonner');

        Route::post('reservations/{reservation}/annuler', [ReservationController::class, 'annuler'])
            ->middleware('throttle:10,1')
            ->name('reservations.annuler');

        // Paiement (étape « Paiement » puis saisie du code)
        Route::get('reservations/{reservation}/paiement', [PaiementController::class, 'create'])->name('paiement.create');
        Route::post('reservations/{reservation}/paiement', [PaiementController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('paiement.store');
        Route::get('paiements/{paiement}/confirmation', [PaiementController::class, 'code'])->name('paiement.code');
        Route::post('paiements/{paiement}/confirmation', [PaiementController::class, 'confirmer'])
            ->middleware('throttle:10,1')
            ->name('paiement.confirmer');
    });
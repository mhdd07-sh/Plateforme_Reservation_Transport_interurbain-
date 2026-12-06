<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

/**
 * Remplace l'alias « verified » : un compte dont l'e-mail n'est pas vérifié est renvoyé vers NOTRE page
 * (route « compte.verification »), et non vers la route « verification.notice » qu'un autre
 * paquet ou modèle du projet peut avoir redéfinie.
 */
class EmailVerifie extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        return parent::handle($request, $next, $redirectToRoute ?: 'compte.verification');
    }
}
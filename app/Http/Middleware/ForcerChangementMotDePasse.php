<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant qu'un utilisateur a un mot de passe provisoire (compte créé par l'administrateur),
 * il ne peut qu'accéder à son profil pour le changer, ou se déconnecter.
 */
class ForcerChangementMotDePasse
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->doit_changer_mot_de_passe && ! $request->routeIs('profile.*', 'password.*', 'logout')) {
            return redirect()
                ->route('profile.edit')
                ->with('erreur', 'Pour votre sécurité, choisissez un nouveau mot de passe avant de continuer.');
        }

        return $next($request);
    }
}
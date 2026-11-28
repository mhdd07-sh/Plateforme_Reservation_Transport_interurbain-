<x-mail::message>
# Bienvenue sur {{ config('app.name') }}

Bonjour {{ $transporteur->user->name }},

L'administration a créé votre compte transporteur **{{ $transporteur->nomAffiche() }}**. Voici vos identifiants de connexion :

<x-mail::panel>
**Identifiant :** {{ $transporteur->user->email }} (ou votre numéro de téléphone)<br>
**Mot de passe provisoire :** `{{ $motDePasse }}`
</x-mail::panel>

@if ($valide)
Votre compte est déjà validé : dès votre connexion, vous pourrez ajouter vos véhicules et publier vos trajets.
@else
Votre compte est en attente de validation par l'administration. Vous pourrez ajouter vos véhicules et publier vos trajets dès sa validation.
@endif

<x-mail::button :url="$url">
Me connecter
</x-mail::button>

**Important :** pour votre sécurité, vous devrez choisir un nouveau mot de passe dès votre première connexion. Ne partagez jamais ce mot de passe.

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
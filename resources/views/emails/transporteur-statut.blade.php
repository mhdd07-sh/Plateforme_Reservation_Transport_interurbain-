<x-mail::message>
# {{ \App\Notifications\StatutTransporteurChange::SUJETS[$evenement] ?? 'Mise à jour de votre compte' }}

Bonjour {{ $transporteur->user->name }},

@if ($evenement === 'valide')
Bonne nouvelle : votre compte **{{ $transporteur->nomAffiche() }}** a été validé par l'administration. Vous pouvez dès maintenant ajouter vos véhicules et publier vos trajets.
@elseif ($evenement === 'reactive')
Votre compte **{{ $transporteur->nomAffiche() }}** a été réactivé. Vos véhicules et vos trajets sont de nouveau disponibles.
@elseif ($evenement === 'suspendu')
Votre compte **{{ $transporteur->nomAffiche() }}** a été suspendu. Vos trajets ne sont plus visibles des voyageurs ; les réservations déjà payées restent valides.
@else
Après examen, votre demande d'inscription pour **{{ $transporteur->nomAffiche() }}** n'a pas été retenue.
@endif

@if (in_array($evenement, ['valide', 'reactive'], true))
<x-mail::button :url="$url">
Accéder à mon espace
</x-mail::button>
@elseif ($support)
Pour toute question, contactez l'administration au **{{ $support }}**.
@endif

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
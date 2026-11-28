<x-mail::message>
# Votre trajet a été annulé

Bonjour {{ $nom }},

L'administration a annulé votre trajet **{{ $trajet->ville_depart }} → {{ $trajet->ville_arrivee }}** prévu le {{ $trajet->date_depart->translatedFormat('l d F Y') }} à {{ substr($trajet->heure_depart, 0, 5) }}.

<x-mail::panel>
@if ($motif)
**Motif :** {{ $motif }}<br>
@endif
**Réservations remboursées :** {{ $remboursees }}<br>
**Retenues non payées libérées :** {{ $liberees }}
</x-mail::panel>

Les voyageurs concernés ont été prévenus par e-mail et remboursés automatiquement.

@if ($support)
Pour toute question, contactez l'administration au **{{ $support }}**.
@endif

<x-mail::button :url="$url">
Voir mes trajets
</x-mail::button>

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
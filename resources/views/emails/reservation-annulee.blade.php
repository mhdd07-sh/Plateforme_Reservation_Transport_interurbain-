<x-mail::message>
# Réservation annulée

Bonjour {{ $reservation->user->name }},

Votre réservation **{{ $reservation->reference }}** a été annulée.

<x-mail::panel>
**Trajet :** {{ $trajet->ville_depart }} → {{ $trajet->ville_arrivee }}<br>
**Départ prévu :** {{ $trajet->date_depart->translatedFormat('l d F Y') }} à {{ substr($trajet->heure_depart, 0, 5) }}<br>
@if ($reservation->motif_annulation)
**Motif :** {{ $reservation->motif_annulation }}<br>
@endif
**Montant :** {{ number_format($reservation->montant_total, 0, ',', ' ') }} FCFA
</x-mail::panel>

@if ($remboursee)
**Remboursement :** les {{ number_format($reservation->montant_total, 0, ',', ' ') }} FCFA vous sont remboursés intégralement via {{ $moyen }}.
@else
Aucun paiement n'avait été effectué pour cette réservation : il n'y a rien à rembourser.
@endif

<x-mail::button :url="$urlRecherche">
Rechercher un autre trajet
</x-mail::button>

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
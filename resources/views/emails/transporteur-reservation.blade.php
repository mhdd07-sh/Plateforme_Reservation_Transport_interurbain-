<x-mail::message>
@if ($evenement === 'confirmee')
# Nouvelle réservation sur votre trajet
@else
# Une réservation a été annulée
@endif

Bonjour {{ $nom }},

@if ($evenement === 'confirmee')
**{{ $passager->name }}** vient de confirmer la réservation **{{ $reservation->reference }}** sur votre trajet.
@else
**{{ $passager->name }}** a annulé la réservation **{{ $reservation->reference }}**. Les places sont de nouveau disponibles à la vente.
@endif

<x-mail::panel>
**Trajet :** {{ $trajet->ville_depart }} → {{ $trajet->ville_arrivee }}<br>
**Départ :** {{ $trajet->date_depart->translatedFormat('l d F Y') }} à {{ substr($trajet->heure_depart, 0, 5) }}<br>
@if ($evenement === 'confirmee')
**Passager :** {{ $passager->name }}@if ($passager->telephone) (+221 {{ \App\Support\Telephone::formater($passager->telephone) }})@endif<br>
@if ($reservation->vehicule_entier)
**Réservation :** véhicule entier, {{ $reservation->entreprise }} ({{ $reservation->nombre_passagers }} passager(s))<br>
@if ($reservation->motif_deplacement)
**Motif du déplacement :** {{ $reservation->motif_deplacement }}<br>
@endif
@else
**Siège(s) :** {{ $sieges }}<br>
@endif
**Montant réglé par le voyageur :** {{ number_format($reservation->montant_total, 0, ',', ' ') }} FCFA ({{ $moyen }})<br>
@else
**Places libérées :** {{ $reservation->nombre_places }}<br>
**Montant remboursé au voyageur :** {{ number_format($reservation->montant_total, 0, ',', ' ') }} FCFA<br>
@endif
**Places encore disponibles :** {{ $placesRestantes }}
</x-mail::panel>

<x-mail::button :url="$url">
Voir le trajet
</x-mail::button>

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
<x-mail::message>
# Votre billet est confirmé

Bonjour {{ $reservation->user->name }},

Votre paiement a bien été reçu : votre réservation **{{ $reservation->reference }}** est confirmée.

<x-mail::panel>
**Trajet :** {{ $trajet->ville_depart }} → {{ $trajet->ville_arrivee }}<br>
**Départ :** {{ $trajet->date_depart->translatedFormat('l d F Y') }} à {{ substr($trajet->heure_depart, 0, 5) }}<br>
**Transporteur :** {{ $compagnie }}<br>
**Siège(s) :** {{ $sieges }}<br>
**Montant réglé :** {{ number_format($reservation->montant_total, 0, ',', ' ') }} FCFA ({{ $moyen }})
</x-mail::panel>

<x-mail::button :url="$url">
Voir mon billet
</x-mail::button>

Présentez-vous 30 minutes avant le départ avec une pièce d'identité valide et le QR code de votre billet.

L'annulation est possible jusqu'à {{ \App\Models\Reservation::DELAI_ANNULATION_HEURES }} heures avant le départ, avec remboursement intégral.

Cordialement,<br>
L'équipe {{ config('app.name') }}
</x-mail::message>
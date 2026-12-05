@php
    $vehicule = $trajet->vehicule;
    $user = auth()->user();
    $compagnie = $trajet->transporteur->nom_compagnie ?? 'Transporteur';
    $tarifPlaces = $trajet->prix_unitaire * $vehicule->capacite;
    $economie = max(0, $tarifPlaces - $prix);
    $champ = 'mt-1 block w-full rounded-lg border border-[#D1D5DB] bg-white px-4 py-3 font-body-md text-body-md focus:border-primary-container focus:ring-2 focus:ring-primary-container/15';
@endphp

<x-app-layout>
    <div class="mx-auto max-w-[1200px] space-y-6 px-4 py-8 sm:px-8">
        <a href="{{ route('trajets.show', $trajet) }}" class="inline-flex items-center gap-1 font-label-lg text-label-lg text-primary-container hover:underline">
            <x-ui.icon>arrow_back</x-ui.icon> Retour au trajet
        </a>

        <x-voyageur.etapes :actuelle="2" />

        <form method="POST" action="{{ route('voyageur.vehicule-entier.store', $trajet) }}"
              x-data="{ passagers: {{ (int) old('nombre_passagers', min($vehicule->capacite, 10)) }}, prix: {{ $prix }} }"
              class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px]">
            @csrf

            <section class="space-y-6 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-6 shadow-card">
                <div>
                    <p class="font-label-md text-label-md uppercase tracking-wider text-primary-container">Voyage de groupe ou d'entreprise</p>
                    <h1 class="mt-1 font-headline-lg-mobile text-headline-lg-mobile sm:font-headline-lg sm:text-headline-lg">Réserver tout le véhicule</h1>
                    <p class="mt-1 font-body-md text-body-md text-on-surface-variant">
                        Séminaire, mission, événement, sortie : le véhicule vous est réservé en exclusivité. Vous réglez le trajet en une seule fois.
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <x-input-label for="entreprise" value="Entreprise ou organisation *" />
                        <x-text-input id="entreprise" name="entreprise" type="text" class="mt-1" maxlength="120"
                            :value="old('entreprise')" placeholder="Ex : Baol Corp, Association des étudiants..." required />
                        <x-input-error :messages="$errors->get('entreprise')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="nombre_passagers" value="Nombre de passagers *" />
                        <x-text-input id="nombre_passagers" name="nombre_passagers" type="number" class="mt-1"
                            min="1" max="{{ $vehicule->capacite }}" x-model.number="passagers" required />
                        <p class="mt-1 font-body-sm text-body-sm text-on-surface-variant">Le véhicule compte {{ $vehicule->capacite }} places au maximum.</p>
                        <x-input-error :messages="$errors->get('nombre_passagers')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="motif_deplacement" value="Motif du déplacement (facultatif)" />
                        <textarea id="motif_deplacement" name="motif_deplacement" rows="3" maxlength="255" class="{{ $champ }}"
                                  placeholder="Ex : Séminaire annuel de l'entreprise à Saint-Louis">{{ old('motif_deplacement') }}</textarea>
                        <x-input-error :messages="$errors->get('motif_deplacement')" class="mt-2" />
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="flex items-start gap-3 rounded-xl bg-surface-container-low p-4">
                        <x-ui.icon class="text-primary-container">lock</x-ui.icon>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Exclusivité : aucun autre voyageur ne peut réserver ce trajet.</p>
                    </div>
                    <div class="flex items-start gap-3 rounded-xl bg-surface-container-low p-4">
                        <x-ui.icon class="text-primary-container">qr_code_2</x-ui.icon>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">Un seul billet avec QR code pour tout votre groupe.</p>
                    </div>
                    <div class="flex items-start gap-3 rounded-xl bg-surface-container-low p-4">
                        <x-ui.icon class="text-primary-container">event_busy</x-ui.icon>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">
                            Annulation et remboursement jusqu'à {{ \App\Models\Reservation::DELAI_ANNULATION_VEHICULE_ENTIER_HEURES }} h avant le départ.
                        </p>
                    </div>
                </div>
            </section>

            <aside class="h-fit space-y-4 rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-6 shadow-card lg:sticky lg:top-24">
                <h2 class="font-headline-md text-headline-md">Récapitulatif</h2>

                <div class="rounded-xl bg-surface-container-low p-4">
                    <div class="font-headline-sm text-headline-sm">{{ $trajet->ville_depart }} → {{ $trajet->ville_arrivee }}</div>
                    <div class="mt-1 font-body-sm text-body-sm text-on-surface-variant">
                        {{ $trajet->date_depart->translatedFormat('l d F Y') }} · Départ {{ substr($trajet->heure_depart, 0, 5) }}
                    </div>

                    @if ($trajet->lieu_depart)
                        <div class="font-body-sm text-body-sm text-on-surface-variant">Rendez-vous : {{ $trajet->lieu_depart }}</div>
                    @endif

                    <div class="font-body-sm text-body-sm text-on-surface-variant">
                        {{ $compagnie }} · {{ ucfirst($vehicule->type_vehicule) }} · {{ $vehicule->capacite }} places
                    </div>
                </div>

                <dl class="space-y-2 font-body-md text-body-md">
                    <div class="flex justify-between gap-3">
                        <dt class="text-on-surface-variant">Véhicule entier ({{ $vehicule->capacite }} places)</dt>
                        <dd>{{ number_format($prix, 0, ',', ' ') }} FCFA</dd>
                    </div>
                    @if ($economie > 0)
                        <div class="flex justify-between gap-3 text-primary-container">
                            <dt>Économie par rapport aux places à l'unité</dt>
                            <dd>{{ number_format($economie, 0, ',', ' ') }} FCFA</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-on-surface-variant">Frais de service</dt><dd>0 FCFA</dd></div>
                </dl>

                <div class="rounded-xl bg-surface-container-low p-4">
                    <div class="font-label-sm text-label-sm uppercase text-on-surface-variant">Total à payer</div>
                    <div class="font-headline-lg text-headline-lg text-primary-container">{{ number_format($prix, 0, ',', ' ') }} FCFA</div>
                    <div class="font-body-sm text-body-sm text-on-surface-variant">
                        Soit environ <span x-text="new Intl.NumberFormat('fr-FR').format(Math.round(prix / Math.max(1, passagers)))"></span> FCFA par passager
                    </div>
                </div>

                <x-primary-button class="w-full">
                    Continuer vers le paiement <x-ui.icon>arrow_forward</x-ui.icon>
                </x-primary-button>
                <p class="text-center font-label-sm text-label-sm text-on-surface-variant">
                    Le véhicule est retenu {{ \App\Models\Reservation::DELAI_EXPIRATION_MINUTES }} minutes pour vous laisser le temps de payer.
                </p>
            </aside>
        </form>
    </div>
</x-app-layout>
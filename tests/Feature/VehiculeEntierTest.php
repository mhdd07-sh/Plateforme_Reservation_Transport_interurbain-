<?php

namespace Tests\Feature;

use App\Exceptions\ReservationImpossibleException;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Siege;
use App\Models\Trajet;
use App\Models\Transporteur;
use App\Models\User;
use App\Models\Vehicule;
use App\Notifications\ReservationConfirmee;
use App\Notifications\ReservationPourTransporteur;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreeDonneesTransport;
use Tests\TestCase;

class VehiculeEntierTest extends TestCase
{
    use RefreshDatabase;
    use CreeDonneesTransport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'entreprise' => 'Baol Corp',
            'nombre_passagers' => 12,
            'motif_deplacement' => 'Séminaire annuel',
        ], $surcharge);
    }

    /** Paiement complet par les routes (initiation puis code de confirmation). */
    private function payer(User $voyageur, Reservation $reservation): void
    {
        $this->actingAs($voyageur)->post(route('voyageur.paiement.store', $reservation), [
            'moyen' => 'wave', 'numero' => '77 123 45 67', 'accepte_cgv' => '1',
        ]);

        $this->actingAs($voyageur)->post(
            route('voyageur.paiement.confirmer', Paiement::latest('id')->first()),
            ['code' => '123456']
        );
    }

    private function reserverEtPayer(User $voyageur, Trajet $trajet): Reservation
    {
        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees());

        $reservation = Reservation::latest('id')->first();
        $this->payer($voyageur, $reservation);

        return $reservation->fresh();
    }

    public function test_la_page_du_trajet_propose_la_reservation_du_vehicule_entier(): void
    {
        $trajet = $this->creerTrajetPublie();

        $this->assertTrue($trajet->fresh()->vehicule_entier_autorise);
        $this->get(route('trajets.show', $trajet))->assertOk()->assertSee('Réservez tout le véhicule');
    }

    public function test_un_voyageur_reserve_tout_le_vehicule(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie(18, 2000);

        $this->actingAs($voyageur)->get(route('voyageur.vehicule-entier.create', $trajet))->assertOk()->assertSee('Entreprise');

        $this->actingAs($voyageur)
            ->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees())
            ->assertRedirect(route('voyageur.paiement.create', Reservation::first()));

        $reservation = Reservation::first();

        $this->assertTrue($reservation->vehicule_entier);
        $this->assertSame(Reservation::STATUT_EN_ATTENTE, $reservation->statut);
        $this->assertSame(18, $reservation->nombre_places);
        $this->assertSame(36000, $reservation->montant_total);
        $this->assertSame('Baol Corp', $reservation->entreprise);
        $this->assertSame(12, $reservation->nombre_passagers);
        $this->assertSame('Séminaire annuel', $reservation->motif_deplacement);
        $this->assertSame(18, $reservation->sieges()->count());
        $this->assertSame(0, $trajet->fresh()->placesDisponibles());
    }

    public function test_le_transporteur_peut_fixer_un_prix_forfaitaire(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie(18, 2000);
        $trajet->update(['prix_vehicule_entier' => 30000]);

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees());

        $this->assertSame(30000, Reservation::first()->montant_total);
    }

    public function test_impossible_si_des_places_sont_deja_reservees(): void
    {
        $trajet = $this->creerTrajetPublie();
        app(ReservationService::class)->reserver(User::factory()->voyageur()->create(), $trajet, [$trajet->siegesLibres()->first()->id]);

        $voyageur = User::factory()->voyageur()->create();

        $this->actingAs($voyageur)->get(route('voyageur.vehicule-entier.create', $trajet))
            ->assertRedirect(route('trajets.show', $trajet));

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees())
            ->assertRedirect(route('trajets.show', $trajet))
            ->assertSessionHas('erreur');

        $this->assertSame(0, Reservation::where('vehicule_entier', true)->count());
    }

    public function test_impossible_si_le_transporteur_ne_l_autorise_pas(): void
    {
        $trajet = $this->creerTrajetPublie();
        $trajet->update(['vehicule_entier_autorise' => false]);

        $this->actingAs(User::factory()->voyageur()->create())
            ->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees())
            ->assertRedirect(route('trajets.show', $trajet))
            ->assertSessionHas('erreur');

        $this->assertSame(0, Reservation::count());
    }

    public function test_les_champs_sont_valides(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie(18);

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees(['nombre_passagers' => 19]))
            ->assertSessionHasErrors('nombre_passagers');

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees(['nombre_passagers' => 0]))
            ->assertSessionHasErrors('nombre_passagers');

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees(['entreprise' => '']))
            ->assertSessionHasErrors('entreprise');

        $this->assertSame(0, Reservation::count());
    }

    public function test_un_transporteur_ne_peut_pas_reserver_un_vehicule_entier(): void
    {
        $trajet = $this->creerTrajetPublie();

        $this->actingAs(User::factory()->transporteur()->create())
            ->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees())
            ->assertForbidden();
    }

    public function test_apres_la_privatisation_plus_aucun_siege_n_est_reservable(): void
    {
        $trajet = $this->creerTrajetPublie(18);
        $this->actingAs(User::factory()->voyageur()->create())
            ->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees());

        $this->getJson(route('trajets.sieges', $trajet))
            ->assertOk()
            ->assertJson(['libres' => 0])
            ->assertJsonCount(18, 'occupes');

        $this->expectException(ReservationImpossibleException::class);
        app(ReservationService::class)->reserver(User::factory()->voyageur()->create(), $trajet, [Siege::where('vehicule_id', $trajet->vehicule_id)->value('id')]);
    }

    public function test_une_privatisation_expiree_libere_le_trajet(): void
    {
        $trajet = $this->creerTrajetPublie(18);
        $this->actingAs(User::factory()->voyageur()->create())
            ->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees());

        Reservation::query()->update(['expire_at' => now()->subMinute()]);

        $this->getJson(route('trajets.sieges', $trajet))->assertOk()->assertJson(['libres' => 18, 'occupes' => []]);

        // La retenue expirée n'est pas encore nettoyée en base : on prend un siège du véhicule directement.
        $siege = Siege::where('vehicule_id', $trajet->vehicule_id)->value('id');

        $reservation = app(ReservationService::class)->reserver(User::factory()->voyageur()->create(), $trajet, [$siege]);

        $this->assertSame(Reservation::STATUT_EN_ATTENTE, $reservation->statut);
    }

    public function test_le_paiement_confirme_la_privatisation_et_le_billet_la_mentionne(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();

        $reservation = $this->reserverEtPayer($voyageur, $trajet);

        $this->assertSame(Reservation::STATUT_CONFIRMEE, $reservation->statut);

        $this->actingAs($voyageur)
            ->get(route('voyageur.reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Véhicule entier')
            ->assertSee('Baol Corp');
    }

    public function test_un_vehicule_entier_s_annule_jusqu_a_48h_avant_le_depart(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();
        $reservation = $this->reserverEtPayer($voyageur, $trajet);

        // Départ dans 30 h : trop tard pour un véhicule entier (48 h).
        $depart = now()->addHours(30);
        $trajet->update(['date_depart' => $depart->toDateString(), 'heure_depart' => $depart->format('H:i:s')]);

        $this->assertFalse($reservation->fresh()->peutEtreAnnulee());
        $this->actingAs($voyageur)->post(route('voyageur.reservations.annuler', $reservation))->assertForbidden();

        // Départ dans 3 jours : annulation et remboursement intégral.
        $trajet->update(['date_depart' => now()->addDays(3)->toDateString(), 'heure_depart' => '08:30:00']);

        $this->actingAs($voyageur)->post(route('voyageur.reservations.annuler', $reservation))->assertRedirect();

        $this->assertSame(Reservation::STATUT_ANNULEE, $reservation->fresh()->statut);
        $this->assertSame(Paiement::STATUT_REMBOURSE, $reservation->fresh()->paiement->statut_paiement);
        $this->assertSame(18, $trajet->siegesLibres()->count());
    }

    public function test_une_place_seule_reste_annulable_a_24h(): void
    {
        $trajet = $this->creerTrajetPublie();
        $reservation = $this->creerReservationSimple($trajet);
        $reservation->confirmer();

        $depart = now()->addHours(30);
        $trajet->update(['date_depart' => $depart->toDateString(), 'heure_depart' => $depart->format('H:i:s')]);

        $this->assertSame(24, $reservation->fresh()->delaiAnnulationHeures());
        $this->assertTrue($reservation->fresh()->peutEtreAnnulee());

        $reservation->update(['vehicule_entier' => true]);

        $this->assertSame(48, $reservation->fresh()->delaiAnnulationHeures());
        $this->assertFalse($reservation->fresh()->peutEtreAnnulee());
    }

    public function test_le_transporteur_est_prevenu_et_voit_l_entreprise(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();

        $this->actingAs($voyageur)->post(route('voyageur.vehicule-entier.store', $trajet), $this->donnees());
        $reservation = Reservation::first();

        Notification::fake();
        $this->payer($voyageur, $reservation);

        Notification::assertSentTo($voyageur, ReservationConfirmee::class);
        Notification::assertSentTo(
            $trajet->transporteur->user,
            ReservationPourTransporteur::class,
            fn ($n) => $n->evenement === 'confirmee'
        );

        $this->actingAs($trajet->transporteur->user)
            ->get(route('transporteur.trajets.show', $trajet))
            ->assertOk()
            ->assertSee('Baol Corp');
    }

    public function test_les_e_mails_mentionnent_le_vehicule_entier(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();
        $reservation = $this->reserverEtPayer($voyageur, $trajet);

        $client = strtolower((string) (new ReservationConfirmee($reservation))->toMail($voyageur)->render());
        $this->assertStringContainsString('véhicule entier', $client);
        $this->assertStringContainsString('baol corp', $client);

        $transporteur = strtolower((string) (new ReservationPourTransporteur($reservation, 'confirmee'))
            ->toMail($trajet->transporteur->user)->render());
        $this->assertStringContainsString('véhicule entier', $transporteur);
        $this->assertStringContainsString('baol corp', $transporteur);
        $this->assertStringContainsString('séminaire annuel', $transporteur);
    }

    public function test_le_transporteur_regle_l_autorisation_et_le_prix_depuis_le_formulaire(): void
    {
        $transporteur = Transporteur::factory()->create();
        $vehicule = Vehicule::factory()->create(['transporteur_id' => $transporteur->id, 'capacite' => 18]);

        $base = [
            'vehicule_id' => $vehicule->id,
            'ville_depart' => 'Dakar',
            'lieu_depart' => 'Gare routière des Baux Maraîchers',
            'ville_arrivee' => 'Saint-Louis',
            'date_depart' => now()->addDays(2)->toDateString(),
            'prix_unitaire' => 4000,
            'action' => 'brouillon',
        ];

        $this->actingAs($transporteur->user)
            ->post(route('transporteur.trajets.store'), $base + ['heure_depart' => '09:30', 'vehicule_entier_autorise' => '0'])
            ->assertSessionHasNoErrors();

        $this->assertFalse(Trajet::latest('id')->first()->fresh()->vehicule_entier_autorise);

        $this->actingAs($transporteur->user)
            ->post(route('transporteur.trajets.store'), $base + [
                'heure_depart' => '11:30', 'vehicule_entier_autorise' => '1', 'prix_vehicule_entier' => 60000,
            ])
            ->assertSessionHasNoErrors();

        $trajet = Trajet::latest('id')->first()->fresh();

        $this->assertTrue($trajet->vehicule_entier_autorise);
        $this->assertSame(60000, $trajet->prixVehiculeEntier());
    }
}
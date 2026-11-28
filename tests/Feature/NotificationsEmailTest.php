<?php

namespace Tests\Feature;

use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Trajet;
use App\Models\Transporteur;
use App\Models\User;
use App\Notifications\ReservationAnnulee;
use App\Notifications\ReservationConfirmee;
use App\Notifications\StatutTransporteurChange;
use App\Services\Paiement\PaiementServiceInterface;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreeDonneesTransport;
use Tests\TestCase;
use App\Notifications\ReservationPourTransporteur;
use App\Notifications\TrajetAnnuleParAdmin;

class NotificationsEmailTest extends TestCase
{
    use RefreshDatabase;
    use CreeDonneesTransport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function reservationPayee(User $voyageur, Trajet $trajet): Reservation
    {
        $reservation = app(ReservationService::class)->reserver($voyageur, $trajet, [$trajet->siegesLibres()->first()->id]);

        $service = app(PaiementServiceInterface::class);
        $paiement = $service->initier($reservation, Paiement::MOYEN_WAVE, '771234567')->paiement;
        $service->confirmer($paiement, '123456');

        $reservation->update(['operateur_paiement' => 'wave']);
        $reservation->confirmer();

        return $reservation->fresh();
    }

    public function test_le_paiement_envoie_l_e_mail_de_billet_confirme(): void
    {
        Notification::fake();

        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();
        $reservation = app(ReservationService::class)->reserver($voyageur, $trajet, [$trajet->siegesLibres()->first()->id]);

        $this->actingAs($voyageur)->post(route('voyageur.paiement.store', $reservation), [
            'moyen' => 'wave', 'numero' => '77 123 45 67', 'accepte_cgv' => '1',
        ]);
        $this->actingAs($voyageur)->post(route('voyageur.paiement.confirmer', Paiement::first()), ['code' => '123456']);

        Notification::assertSentTo($voyageur, ReservationConfirmee::class);
    }

    public function test_l_annulation_par_le_voyageur_envoie_un_e_mail_avec_remboursement(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $reservation = $this->reservationPayee($voyageur, $this->creerTrajetPublie());

        Notification::fake();

        $this->actingAs($voyageur)->post(route('voyageur.reservations.annuler', $reservation));

        Notification::assertSentTo($voyageur, ReservationAnnulee::class, fn ($n) => $n->remboursee === true);
    }

    public function test_l_annulation_d_un_trajet_previent_chaque_voyageur_concerne(): void
    {
        $trajet = $this->creerTrajetPublie();
        $payeur = User::factory()->voyageur()->create();
        $enAttente = User::factory()->voyageur()->create();

        $this->reservationPayee($payeur, $trajet);
        app(ReservationService::class)->reserver($enAttente, $trajet, [$trajet->siegesLibres()->first()->id]);

        Notification::fake();

        $this->actingAs($trajet->transporteur->user)
            ->post(route('transporteur.trajets.annuler', $trajet), ['motif' => 'Panne', 'confirmation' => '1']);

        Notification::assertSentTo($payeur, ReservationAnnulee::class, fn ($n) => $n->remboursee === true);
        Notification::assertSentTo($enAttente, ReservationAnnulee::class, fn ($n) => $n->remboursee === false);
    }

    public function test_changer_le_statut_d_un_transporteur_le_previent(): void
    {
        Notification::fake();

        $transporteur = Transporteur::factory()->enAttente()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.transporteurs.valider', $transporteur));

        Notification::assertSentTo($transporteur->user, StatutTransporteurChange::class, fn ($n) => $n->evenement === 'valide');
    }

    public function test_les_e_mails_se_rendent_en_francais_avec_le_theme(): void
    {
        $voyageur = User::factory()->voyageur()->create(['name' => 'Fatou Sow']);
        $reservation = $this->reservationPayee($voyageur, $this->creerTrajetPublie());

        $confirmee = strtolower((string) (new ReservationConfirmee($reservation))->toMail($voyageur)->render());
        $this->assertStringContainsString(strtolower($reservation->reference), $confirmee);
        $this->assertStringContainsString('voir mon billet', $confirmee);
        $this->assertStringContainsString('0d5c3a', $confirmee);

        $annulee = strtolower((string) (new ReservationAnnulee($reservation, true))->toMail($voyageur)->render());
        $this->assertStringContainsString('remboursé', $annulee);

        $transporteur = Transporteur::factory()->create();
        foreach (['valide', 'refuse', 'suspendu', 'reactive'] as $evenement) {
            $html = (string) (new StatutTransporteurChange($transporteur, $evenement))->toMail($transporteur->user)->render();
            $this->assertNotSame('', $html);
        }
    }

    public function test_une_panne_d_envoi_n_empeche_pas_l_annulation(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $reservation = $this->reservationPayee($voyageur, $this->creerTrajetPublie());

        // Transport d'e-mail inexistant : l'envoi lève une exception.
        config(['mail.default' => 'transport_inexistant']);

        $this->actingAs($voyageur)->post(route('voyageur.reservations.annuler', $reservation));

        $this->assertSame(Reservation::STATUT_ANNULEE, $reservation->fresh()->statut);
    }

        public function test_le_transporteur_est_prevenu_d_une_reservation_confirmee(): void
    {
        Notification::fake();

        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();
        $reservation = app(ReservationService::class)->reserver($voyageur, $trajet, [$trajet->siegesLibres()->first()->id]);

        $this->actingAs($voyageur)->post(route('voyageur.paiement.store', $reservation), [
            'moyen' => 'wave', 'numero' => '77 123 45 67', 'accepte_cgv' => '1',
        ]);
        $this->actingAs($voyageur)->post(route('voyageur.paiement.confirmer', Paiement::first()), ['code' => '123456']);

        Notification::assertSentTo(
            $trajet->transporteur->user,
            ReservationPourTransporteur::class,
            fn ($n) => $n->evenement === 'confirmee'
        );
    }

    public function test_le_transporteur_est_prevenu_quand_un_voyageur_annule(): void
    {
        $voyageur = User::factory()->voyageur()->create();
        $trajet = $this->creerTrajetPublie();
        $reservation = $this->reservationPayee($voyageur, $trajet);

        Notification::fake();

        $this->actingAs($voyageur)->post(route('voyageur.reservations.annuler', $reservation));

        Notification::assertSentTo(
            $trajet->transporteur->user,
            ReservationPourTransporteur::class,
            fn ($n) => $n->evenement === 'annulee'
        );
    }

    public function test_l_annulation_par_l_admin_previent_le_transporteur_mais_pas_celle_du_transporteur(): void
    {
        $trajet = $this->creerTrajetPublie();
        $this->reservationPayee(User::factory()->voyageur()->create(), $trajet);
        $proprietaire = $trajet->transporteur->user;

        Notification::fake();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.trajets.annuler', $trajet), ['motif' => 'Incident', 'confirmation' => '1']);

        Notification::assertSentTo($proprietaire, TrajetAnnuleParAdmin::class, fn ($n) => $n->remboursees === 1);

        // Cas inverse : le transporteur annule lui-même, il n'est pas notifié par l'admin.
        $autre = $this->creerTrajetPublie();
        Notification::fake();

        $this->actingAs($autre->transporteur->user)
            ->post(route('transporteur.trajets.annuler', $autre), ['confirmation' => '1']);

        Notification::assertNotSentTo($autre->transporteur->user, TrajetAnnuleParAdmin::class);
    }
}
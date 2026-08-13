<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-01-10 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_un_visiteur_non_authentifie_est_redirige_vers_le_login(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('rendez_vous', 0);
    }

    public function test_un_client_peut_reserver_un_creneau_libre(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($user)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseHas('rendez_vous', [
            'user_id' => $user->id,
            'creneau_id' => $creneau->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);
    }

    public function test_double_reservation_du_meme_creneau_est_impossible(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($clientA)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->actingAs($clientB)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_le_meme_client_ne_peut_pas_reserver_deux_fois_le_meme_creneau(): void
    {
        $client = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_reservation_avec_chevauchenent_est_refusee(): void
    {
        $client = User::factory()->create();

        $existant = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);
        $chevauche = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:30:00',
            'duree' => 60,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $existant->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $chevauche->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_chevauchenent_par_minute_est_refuse(): void
    {
        $client = User::factory()->create();

        $existant = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);
        $chevauche = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:59:00',
            'duree' => 30,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $existant->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $chevauche->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_reservation_de_creneaux_contigus_est_autorisee(): void
    {
        $client = User::factory()->create();

        $premier = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);
        $contigu = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '11:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $premier->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $contigu->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseCount('rendez_vous', 2);
    }

    public function test_reservation_d_un_creneau_passe_est_refusee(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-09',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($user)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 0);
    }

    public function test_reservation_d_un_creneau_qui_commence_actuellement_est_refusee(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-10',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($user)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 0);
    }

    public function test_reservation_d_un_creneau_inexistant_est_refusee(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('rendez-vous.store'), ['creneau_id' => 999999])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 0);
    }

    public function test_double_clic_de_reservation_ne_cree_qu_un_seul_rendez_vous(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($user)->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id]);
        $this->actingAs($user)->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id]);

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_un_creneau_reserve_par_un_client_est_indisponible_pour_un_autre(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($clientA)->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id]);

        $this->assertFalse($creneau->fresh()->estDisponible());
        $this->assertTrue($creneau->fresh()->estReserve());

        $this->actingAs($clientB)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_le_client_ne_peut_pas_reserver_sur_un_creneau_avec_un_rendez_vous_confirme(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        RendezVous::factory()->confirmed()->create([
            'user_id' => $clientA->id,
            'creneau_id' => $creneau->id,
        ]);

        $this->actingAs($clientB)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }
}
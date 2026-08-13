<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use App\Policies\RendezVousPolicy;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdgeCasesTest extends TestCase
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

    public function test_reservation_du_creneau_exactement_a_la_frontiere_est_autorisee(): void
    {
        $client = User::factory()->create();

        $premier = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $frontiere = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '11:00:00', 'duree' => 60]);

        $this->actingAs($client)->post(route('rendez-vous.store'), ['creneau_id' => $premier->id]);
        $this->actingAs($client)->post(route('rendez-vous.store'), ['creneau_id' => $frontiere->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseCount('rendez_vous', 2);
    }

    public function test_deux_rendez_vous_qui_se_chevauchent_d_une_minute_sont_refuses(): void
    {
        $client = User::factory()->create();

        $premier = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $chevauche = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:59:00', 'duree' => 60]);

        $this->actingAs($client)->post(route('rendez-vous.store'), ['creneau_id' => $premier->id]);
        $this->actingAs($client)->post(route('rendez-vous.store'), ['creneau_id' => $chevauche->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_un_rendez_vous_annule_ne_compte_pas_dans_le_chevauchement(): void
    {
        $client = User::factory()->create();

        $existant = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $autre = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:30:00', 'duree' => 60]);

        RendezVous::factory()->cancelled()->create([
            'user_id' => $client->id,
            'creneau_id' => $existant->id,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $autre->id])
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseCount('rendez_vous', 2);
    }

    public function test_un_rendez_vous_confirme_chevaucheant_bloque_une_nouvelle_reservation(): void
    {
        $client = User::factory()->create();

        $existant = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $chevauche = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:30:00', 'duree' => 60]);

        RendezVous::factory()->confirmed()->create([
            'user_id' => $client->id,
            'creneau_id' => $existant->id,
        ]);

        $this->actingAs($client)
            ->post(route('rendez-vous.store'), ['creneau_id' => $chevauche->id])
            ->assertSessionHasErrors('creneau_id');

        $this->assertDatabaseCount('rendez_vous', 1);
    }

    public function test_la_policy_rendez_vous_autorise_le_proprietaire_a_annuler(): void
    {
        $policy = app(RendezVousPolicy::class);
        $clientA = User::factory()->create();
        $rdv = RendezVous::factory()->create(['user_id' => $clientA->id]);

        $this->assertTrue($policy->cancel($clientA, $rdv));
        $this->assertTrue($policy->view($clientA, $rdv));
    }

    public function test_la_policy_rendez_vous_refuse_un_autre_client(): void
    {
        $policy = app(RendezVousPolicy::class);
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $rdv = RendezVous::factory()->create(['user_id' => $clientA->id]);

        $this->assertFalse($policy->cancel($clientB, $rdv));
        $this->assertFalse($policy->view($clientB, $rdv));
    }

    public function test_la_policy_rendez_vous_autorise_l_admin(): void
    {
        $policy = app(RendezVousPolicy::class);
        $admin = User::factory()->admin()->create();
        $clientA = User::factory()->create();
        $rdv = RendezVous::factory()->create(['user_id' => $clientA->id]);

        $this->assertTrue($policy->cancel($admin, $rdv));
        $this->assertTrue($policy->view($admin, $rdv));
    }

    public function test_un_client_ne_peut_pas_voir_le_rendez_vous_d_un_autre(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $rdvA = RendezVous::factory()->create(['user_id' => $clientA->id]);
        $rdvB = RendezVous::factory()->create(['user_id' => $clientB->id]);

        $response = $this->actingAs($clientA)->get(route('rendez-vous.index'));
        $response->assertOk();
        $response->assertSee($rdvA->creneau->date->format('d/m/Y'));
        $response->assertDontSee($rdvB->creneau->date->format('d/m/Y'));
    }

    public function test_tentative_d_acces_a_une_route_admin_sans_authentification(): void
    {
        $this->get(route('admin.creneaux.index'))->assertRedirect(route('login'));
        $this->get(route('admin.rendez-vous.index'))->assertRedirect(route('login'));
        $this->get(route('admin.creneaux.create'))->assertRedirect(route('login'));
    }

    public function test_tentative_d_acces_aux_routes_admin_par_un_client(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.creneaux.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.creneaux.create'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.rendez-vous.index'))->assertForbidden();
    }

    public function test_un_creneau_passe_est_exclu_du_scope_disponibles(): void
    {
        Creneau::factory()->create(['date' => '2026-01-09', 'heure_debut' => '10:00:00', 'duree' => 60]);
        Creneau::factory()->create(['date' => '2026-01-10', 'heure_debut' => '09:00:00', 'duree' => 60]);

        $this->assertDatabaseCount('creneaux', 2);
        $this->assertEquals(0, Creneau::query()->disponibles()->count());
    }
}
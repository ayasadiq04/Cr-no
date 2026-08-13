<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesAndControllersTest extends TestCase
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

    public function test_la_liste_des_creneaux_est_accessible_aux_visiteurs(): void
    {
        Creneau::factory()->create([
            'date' => '2026-01-12',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->get(route('creneaux.index'))
            ->assertOk()
            ->assertSee('Créneaux disponibles');
    }

    public function test_la_liste_des_creneaux_n_affiche_pas_les_creneaux_passes(): void
    {
        $futur = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $passe = Creneau::factory()->create(['date' => '2026-01-09', 'heure_debut' => '10:00:00', 'duree' => 60]);

        $response = $this->get(route('creneaux.index'));

        $response->assertOk();
        $response->assertSee($futur->date->format('d/m/Y'));
        $response->assertDontSee($passe->date->format('d/m/Y'));
    }

    public function test_la_liste_des_creneaux_n_affiche_pas_les_creneaux_reserves(): void
    {
        $client = User::factory()->create();
        $reserve = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $libre = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '11:00:00', 'duree' => 60]);

        RendezVous::factory()->create([
            'user_id' => $client->id,
            'creneau_id' => $reserve->id,
        ]);

        $response = $this->get(route('creneaux.index'));

        $response->assertOk();
        $response->assertSee($libre->date->format('d/m/Y'));
        $response->assertDontSee($reserve->heure_debut->format('H:i'));
    }

    public function test_le_message_aucun_creneau_disponible_est_affiche(): void
    {
        Creneau::factory()->passe()->count(3)->create();

        $this->get(route('creneaux.index'))
            ->assertOk()
            ->assertSee('Aucun créneau disponible');
    }

    public function test_le_detail_d_un_creneau_est_accessible(): void
    {
        $creneau = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);

        $this->get(route('creneaux.show', $creneau))
            ->assertOk()
            ->assertSee($creneau->date->format('d/m/Y'));
    }

    public function test_le_client_accede_a_son_espace(): void
    {
        $client = User::factory()->create();
        $rdv = RendezVous::factory()->create(['user_id' => $client->id]);

        $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertSee('Mon espace');
    }

    public function test_un_visiteur_est_redirige_depuis_l_espace_client(): void
    {
        $this->get(route('client.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_un_visiteur_est_redirige_depuis_mes_rendez_vous(): void
    {
        $this->get(route('rendez-vous.index'))
            ->assertRedirect(route('login'));
    }

    public function test_le_dashboard_admin_affiche_les_statistiques(): void
    {
        $admin = User::factory()->admin()->create();
        Creneau::factory()->count(3)->create();
        RendezVous::factory()->pending()->create(['user_id' => User::factory()->create()->id]);
        RendezVous::factory()->confirmed()->create(['user_id' => User::factory()->create()->id]);
        RendezVous::factory()->cancelled()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tableau de bord administrateur')
            ->assertSee('3');
    }

    public function test_le_formulaire_de_creation_de_creneau_est_accessible(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.creneaux.create'))
            ->assertOk();
    }

    public function test_le_formulaire_d_edition_de_creneau_est_accessible(): void
    {
        $admin = User::factory()->admin()->create();
        $creneau = Creneau::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.creneaux.edit', $creneau))
            ->assertOk();
    }
}
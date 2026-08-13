<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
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

    public function test_l_administrateur_accede_au_dashboard_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_un_client_ne_peut_pas_acceder_au_dashboard_admin(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_un_visiteur_non_authentifie_est_redirige_depuis_le_dashboard_admin(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_l_administrateur_accede_a_la_gestion_des_creneaux(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.creneaux.index'))
            ->assertOk();
    }

    public function test_un_client_ne_peut_pas_acceder_a_la_gestion_des_creneaux(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('admin.creneaux.index'))
            ->assertForbidden();
    }

    public function test_l_admin_peut_creer_un_creneau(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertRedirect(route('admin.creneaux.index'));

        $this->assertDatabaseHas('creneaux', [
            'date' => '2026-01-15 00:00:00',
            'heure_debut' => '10:00',
            'duree' => 60,
        ]);
    }

    public function test_un_client_ne_peut_pas_creer_un_creneau(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_l_admin_peut_modifier_un_creneau(): void
    {
        $admin = User::factory()->admin()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-15',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.creneaux.update', $creneau), [
                'date' => '2026-01-16',
                'heure_debut' => '14:00',
                'duree' => 90,
            ])
            ->assertRedirect(route('admin.creneaux.index'));

        $this->assertDatabaseHas('creneaux', [
            'id' => $creneau->id,
            'date' => '2026-01-16 00:00:00',
            'heure_debut' => '14:00',
            'duree' => 90,
        ]);
    }

    public function test_un_client_ne_peut_pas_modifier_un_creneau(): void
    {
        $client = User::factory()->create();
        $creneau = Creneau::factory()->create();

        $this->actingAs($client)
            ->put(route('admin.creneaux.update', $creneau), [
                'date' => '2026-01-16',
                'heure_debut' => '14:00',
                'duree' => 90,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('creneaux', [
            'id' => $creneau->id,
            'duree' => $creneau->duree,
        ]);
    }

    public function test_l_admin_peut_supprimer_un_creneau_sans_rendez_vous(): void
    {
        $admin = User::factory()->admin()->create();
        $creneau = Creneau::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.creneaux.destroy', $creneau))
            ->assertRedirect(route('admin.creneaux.index'));

        $this->assertDatabaseMissing('creneaux', ['id' => $creneau->id]);
    }

    public function test_un_client_ne_peut_pas_supprimer_un_creneau(): void
    {
        $client = User::factory()->create();
        $creneau = Creneau::factory()->create();

        $this->actingAs($client)
            ->delete(route('admin.creneaux.destroy', $creneau))
            ->assertForbidden();

        $this->assertDatabaseHas('creneaux', ['id' => $creneau->id]);
    }

    public function test_l_admin_ne_peut_pas_supprimer_un_creneau_associe_a_un_rendez_vous(): void
    {
        $admin = User::factory()->admin()->create();
        $creneau = Creneau::factory()->create();
        RendezVous::factory()->create(['creneau_id' => $creneau->id]);

        $this->actingAs($admin)
            ->delete(route('admin.creneaux.destroy', $creneau))
            ->assertRedirect(route('admin.creneaux.index'));

        $this->assertDatabaseHas('creneaux', ['id' => $creneau->id]);
        $this->assertDatabaseHas('rendez_vous', ['creneau_id' => $creneau->id]);
    }

    public function test_l_admin_accede_a_la_liste_des_rendez_vous(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.rendez-vous.index'))
            ->assertOk();
    }

    public function test_un_client_ne_peut_pas_acceder_a_la_liste_des_rendez_vous(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('admin.rendez-vous.index'))
            ->assertForbidden();
    }
}
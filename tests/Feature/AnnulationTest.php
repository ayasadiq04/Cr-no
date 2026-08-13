<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnulationTest extends TestCase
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

    public function test_un_client_peut_annuler_son_propre_rendez_vous(): void
    {
        $client = User::factory()->create();
        $rdv = RendezVous::factory()->create([
            'user_id' => $client->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->actingAs($client)
            ->delete(route('rendez-vous.destroy', $rdv))
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdv->id,
            'statut' => RendezVous::STATUT_ANNULE,
        ]);
    }

    public function test_un_client_ne_peut_pas_annuler_le_rendez_vous_d_un_autre_client(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $rdv = RendezVous::factory()->create([
            'user_id' => $clientA->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->actingAs($clientB)
            ->delete(route('rendez-vous.destroy', $rdv))
            ->assertForbidden();

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdv->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);
    }

    public function test_un_visiteur_non_authentifie_ne_peut_pas_annuler(): void
    {
        $clientA = User::factory()->create();
        $rdv = RendezVous::factory()->create([
            'user_id' => $clientA->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->delete(route('rendez-vous.destroy', $rdv))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdv->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);
    }

    public function test_un_creneau_redevient_disponible_apres_annulation(): void
    {
        $client = User::factory()->create();
        $creneau = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $rdv = RendezVous::factory()->create([
            'user_id' => $client->id,
            'creneau_id' => $creneau->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->assertFalse($creneau->fresh()->estDisponible());

        $this->actingAs($client)
            ->delete(route('rendez-vous.destroy', $rdv))
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertTrue($creneau->fresh()->estDisponible());
    }

    public function test_annuler_un_rendez_vous_deja_annule_est_ignore(): void
    {
        $client = User::factory()->create();
        $rdv = RendezVous::factory()->cancelled()->create([
            'user_id' => $client->id,
        ]);

        $this->actingAs($client)
            ->delete(route('rendez-vous.destroy', $rdv))
            ->assertRedirect(route('rendez-vous.index'));

        $this->assertDatabaseHas('rendez_vous', [
            'id' => $rdv->id,
            'statut' => RendezVous::STATUT_ANNULE,
        ]);
    }

    public function test_un_client_peut_voir_ses_propres_rendez_vous(): void
    {
        $client = User::factory()->create();
        $autre = User::factory()->create();

        $monRdv = RendezVous::factory()->create(['user_id' => $client->id]);
        RendezVous::factory()->create(['user_id' => $autre->id]);

        $this->actingAs($client)
            ->get(route('rendez-vous.index'))
            ->assertOk()
            ->assertSee($monRdv->creneau->date->format('d/m/Y'));
    }
}
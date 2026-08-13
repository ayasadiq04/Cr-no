<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormValidationTest extends TestCase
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

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_le_creneau_avec_date_obligatoire(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_avec_date_invalide_est_refuse(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => 'pas-une-date',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('date');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_avec_heure_obligatoire(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_avec_heure_invalide_est_refuse(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '25:99',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_avec_duree_obligatoire(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:00',
                'duree' => '',
            ])
            ->assertSessionHasErrors('duree');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_avec_duree_invalide_est_refuse(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:00',
                'duree' => -5,
            ])
            ->assertSessionHasErrors('duree');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_dans_le_passe_est_refuse(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2020-01-01',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseCount('creneaux', 0);
    }

    public function test_le_creneau_qui_chevauche_un_existant_est_refuse(): void
    {
        Creneau::factory()->create([
            'date' => '2026-01-15',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:30',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseCount('creneaux', 1);
    }

    public function test_un_creneau_valide_est_accepte(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.creneaux.store'), [
                'date' => '2026-01-15',
                'heure_debut' => '10:00',
                'duree' => 60,
            ])
            ->assertRedirect(route('admin.creneaux.index'));

        $this->assertDatabaseCount('creneaux', 1);
    }

    public function test_la_reservation_sans_creneau_id_est_refusee(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('rendez-vous.store'), [])
            ->assertSessionHasErrors('creneau_id');
    }

    public function test_la_reservation_d_un_creneau_reserve_est_refusee(): void
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $creneau = Creneau::factory()->create(['date' => '2026-01-15', 'heure_debut' => '10:00:00', 'duree' => 60]);

        $this->actingAs($clientA)->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id]);

        $this->actingAs($clientB)
            ->post(route('rendez-vous.store'), ['creneau_id' => $creneau->id])
            ->assertSessionHasErrors('creneau_id');
    }

    public function test_la_mise_a_jour_d_un_creneau_en_chevauchant_un_autre_est_refusee(): void
    {
        $admin = $this->admin();
        $existant = Creneau::factory()->create(['date' => '2026-01-15', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $aModifier = Creneau::factory()->create(['date' => '2026-01-15', 'heure_debut' => '12:00:00', 'duree' => 60]);

        $this->actingAs($admin)
            ->put(route('admin.creneaux.update', $aModifier), [
                'date' => '2026-01-15',
                'heure_debut' => '10:30',
                'duree' => 60,
            ])
            ->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseHas('creneaux', [
            'id' => $aModifier->id,
            'heure_debut' => '12:00:00',
        ]);
    }
}
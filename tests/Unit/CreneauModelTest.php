<?php

namespace Tests\Unit;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreneauModelTest extends TestCase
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

    public function test_un_creneau_futur_n_est_pas_passe(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-11',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->assertFalse($creneau->estPasse());
    }

    public function test_un_creneau_passe_est_detecte_comme_passe(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-10',
            'heure_debut' => '08:00:00',
            'duree' => 60,
        ]);

        $this->assertTrue($creneau->estPasse());
    }

    public function test_un_creneau_du_jour_a_une_heure_anterieure_est_passe(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-10',
            'heure_debut' => '09:00:00',
            'duree' => 60,
        ]);

        $this->assertTrue($creneau->estPasse());
    }

    public function test_un_creneau_disponible_est_correctement_identifie(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-11',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->assertTrue($creneau->estDisponible());
    }

    public function test_un_creneau_deja_reserve_n_est_plus_disponible(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-11',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        RendezVous::create([
            'user_id' => $user->id,
            'creneau_id' => $creneau->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->assertFalse($creneau->estDisponible());
        $this->assertTrue($creneau->estReserve());
    }

    public function test_deux_intervalles_qui_se_chevauchent_sont_detectes(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:30:00', 'duree' => 60]);

        $this->assertTrue($a->chevauche($b));
    }

    public function test_un_intervalle_commencant_pendant_un_autre_est_detecte(): void
    {
        $existant = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $nouveau = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:15:00', 'duree' => 60]);

        $this->assertTrue($existant->chevauche($nouveau));
    }

    public function test_un_intervalle_finissant_pendant_un_autre_est_detecte(): void
    {
        $existant = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $nouveau = new Creneau(['date' => '2026-01-11', 'heure_debut' => '09:30:00', 'duree' => 60]);

        $this->assertTrue($existant->chevauche($nouveau));
    }

    public function test_deux_intervalles_qui_ne_se_chevauchent_pas_sont_acceptes(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '12:00:00', 'duree' => 60]);

        $this->assertFalse($a->chevauche($b));
    }

    public function test_les_creneaux_contigus_a_la_frontiere_ne_sont_pas_chevauchants(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '11:00:00', 'duree' => 60]);

        $this->assertFalse($a->chevauche($b));
    }

    public function test_deux_creneaux_a_meme_heure_de_debut_se_chevauchent(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);

        $this->assertTrue($a->chevauche($b));
    }

    public function test_deux_creneaux_a_meme_heure_de_fin_se_chevauchent(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '09:30:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 30]);

        $this->assertTrue($a->chevauche($b));
    }

    public function test_chevauchenent_d_une_seule_minute(): void
    {
        $a = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $b = new Creneau(['date' => '2026-01-11', 'heure_debut' => '10:59:00', 'duree' => 30]);

        $this->assertTrue($a->chevauche($b));
    }

    public function test_un_creneau_exactement_a_l_heure_actuelle_est_considere_passe(): void
    {
        $creneau = Creneau::factory()->create([
            'date' => '2026-01-10',
            'heure_debut' => '10:00:00',
            'duree' => 60,
        ]);

        $this->assertTrue($creneau->estPasse());
        $this->assertFalse($creneau->estDisponible());
    }

    public function test_le_scope_disponibles_exclut_les_creneaux_reserves_et_passes(): void
    {
        $user = User::factory()->create();

        $libre = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);
        $reserve = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '11:00:00', 'duree' => 60]);
        $passe = Creneau::factory()->create(['date' => '2026-01-09', 'heure_debut' => '10:00:00', 'duree' => 60]);

        RendezVous::create([
            'user_id' => $user->id,
            'creneau_id' => $reserve->id,
            'statut' => RendezVous::STATUT_CONFIRME,
        ]);

        $ids = Creneau::query()->disponibles()->pluck('id');

        $this->assertTrue($ids->contains($libre->id));
        $this->assertFalse($ids->contains($reserve->id));
        $this->assertFalse($ids->contains($passe->id));
    }

    public function test_un_creneau_annule_redevient_disponible(): void
    {
        $user = User::factory()->create();
        $creneau = Creneau::factory()->create(['date' => '2026-01-12', 'heure_debut' => '10:00:00', 'duree' => 60]);

        $rdv = RendezVous::create([
            'user_id' => $user->id,
            'creneau_id' => $creneau->id,
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);

        $this->assertFalse($creneau->estDisponible());

        $rdv->update(['statut' => RendezVous::STATUT_ANNULE]);

        $this->assertTrue($creneau->fresh()->estDisponible());
    }
}
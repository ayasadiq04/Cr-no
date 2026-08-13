<?php

namespace Tests\Unit;

use App\Models\RendezVous;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RendezVousModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_rendez_vous_pending_est_detecte(): void
    {
        $rdv = RendezVous::factory()->pending()->create();

        $this->assertTrue($rdv->isPending());
        $this->assertFalse($rdv->isConfirmed());
        $this->assertFalse($rdv->isCancelled());
    }

    public function test_rendez_vous_confirme_est_detecte(): void
    {
        $rdv = RendezVous::factory()->confirmed()->create();

        $this->assertTrue($rdv->isConfirmed());
        $this->assertFalse($rdv->isPending());
        $this->assertFalse($rdv->isCancelled());
    }

    public function test_rendez_vous_annule_est_detecte(): void
    {
        $rdv = RendezVous::factory()->cancelled()->create();

        $this->assertTrue($rdv->isCancelled());
        $this->assertFalse($rdv->isPending());
        $this->assertFalse($rdv->isConfirmed());
    }

    public function test_le_statut_par_defaut_est_en_attente(): void
    {
        $rdv = RendezVous::factory()->create();

        $this->assertTrue($rdv->isPending());
    }

    public function test_relations_belongs_to(): void
    {
        $rdv = RendezVous::factory()->create();

        $this->assertNotNull($rdv->user);
        $this->assertNotNull($rdv->creneau);
        $this->assertEquals($rdv->user_id, $rdv->user->id);
        $this->assertEquals($rdv->creneau_id, $rdv->creneau->id);
    }
}
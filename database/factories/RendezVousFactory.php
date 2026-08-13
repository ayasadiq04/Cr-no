<?php

namespace Database\Factories;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RendezVous>
 */
class RendezVousFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'creneau_id' => Creneau::factory(),
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => RendezVous::STATUT_CONFIRME,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => RendezVous::STATUT_EN_ATTENTE,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => RendezVous::STATUT_ANNULE,
        ]);
    }
}

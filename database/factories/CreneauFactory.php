<?php

namespace Database\Factories;

use App\Models\Creneau;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Creneau>
 */
class CreneauFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d'),
            'heure_debut' => fake()->time('H:i:s'),
            'duree' => 60,
        ];
    }

    public function passe(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->subDay()->format('Y-m-d'),
            'heure_debut' => '10:00:00',
        ]);
    }

    public function aujourdhuiPasse(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now()->format('Y-m-d'),
            'heure_debut' => now()->subHour()->format('H:i:s'),
        ]);
    }

    public function avecDuree(int $duree): static
    {
        return $this->state(fn (array $attributes) => [
            'duree' => $duree,
        ]);
    }
}

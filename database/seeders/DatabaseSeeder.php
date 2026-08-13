<?php

namespace Database\Seeders;

use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use \Illuminate\Database\Console\Seeds\WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Administrateur',
            'email' => 'admin@webcraft.test',
            'password' => 'password',
        ]);

        $clients = User::factory()->client()->count(5)->create();

        $futurs = Creneau::factory()->count(12)->create();
        $passes = Creneau::factory()->passe()->count(4)->create();

        $creneaux = $futurs->merge($passes);

        foreach ($clients as $index => $client) {
            RendezVous::create([
                'user_id' => $client->id,
                'creneau_id' => $futurs[$index]->id,
                'statut' => $index % 2 === 0
                    ? RendezVous::STATUT_EN_ATTENTE
                    : RendezVous::STATUT_CONFIRME,
            ]);
        }

        RendezVous::create([
            'user_id' => $clients->first()->id,
            'creneau_id' => $passes->first()->id,
            'statut' => RendezVous::STATUT_ANNULE,
        ]);
    }
}

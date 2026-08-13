<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_visiteur_voit_la_page_d_accueil(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('WebCraft Studio');
    }

    public function test_un_visiteur_peut_consulter_la_page_d_inscription(): void
    {
        $this->get(route('register'))
            ->assertOk();
    }

    public function test_un_visiteur_peut_s_inscrire(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('client.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'jean@example.com',
            'role' => User::ROLE_CLIENT,
        ]);

        $this->assertAuthenticated();
    }

    public function test_l_inscription_avec_des_donnees_invalides_est_refusee(): void
    {
        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'pas-un-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_un_visiteur_peut_consulter_la_page_de_connexion(): void
    {
        $this->get(route('login'))
            ->assertOk();
    }

    public function test_un_client_peut_se_connecter(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'password',
            'role' => User::ROLE_CLIENT,
        ]);

        $this->post(route('login.store'), [
            'email' => 'client@example.com',
            'password' => 'password',
        ])->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_un_administrateur_est_redirige_vers_le_dashboard_admin_apres_connexion(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_la_connexion_avec_de_mauvais_identifiants_est_refusee(): void
    {
        User::factory()->create([
            'email' => 'client@example.com',
            'password' => 'password',
        ]);

        $this->post(route('login.store'), [
            'email' => 'client@example.com',
            'password' => 'mauvais-mot-de-passe',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_un_client_connecte_peut_se_deconnecter(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
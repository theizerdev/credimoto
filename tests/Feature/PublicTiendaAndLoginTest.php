<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTiendaAndLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_route_always_redirects_to_admin_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect(route('admin.dashboard'));

        $this->get('/admin/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_tienda_and_web_register_routes_do_not_exist(): void
    {
        $this->get('/tienda')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }

    public function test_all_web_auth_screens_share_unified_motorcycle_materialize_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('authentication-cover')
            ->assertSee('moto-auth-cover')
            ->assertSee('financiamiento de motos')
            ->assertSee('Inversiones Danger 3000 C.A.')
            ->assertDontSee('btn-text-facebook')
            ->assertDontSee('Crear una cuenta');

        $this->get('/password/reset')
            ->assertOk()
            ->assertSee('authentication-cover')
            ->assertSee('moto-auth-cover')
            ->assertSee('Recuperación de acceso');

        $this->get('/password/reset/sample-token?email=admin@example.com')
            ->assertOk()
            ->assertSee('authentication-cover')
            ->assertSee('moto-auth-cover')
            ->assertSee('Nueva contraseña');
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
    }

    public function test_visitante_sin_sesion_es_redirigido_al_login(): void
    {
        $this->get('/admin/productos')
            ->assertRedirect('/admin/login');
    }

    public function test_cliente_autenticado_recibe_403_en_admin(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)
            ->get('/admin/productos')
            ->assertForbidden();
    }

    public function test_admin_ve_listado_de_productos(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get('/admin/productos')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Index')
                ->has('products.data')
                ->where('perPage', 15));
    }

    public function test_login_incorrecto_no_crea_sesion(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'nadie@ejemplo.com',
                'password' => 'incorrecta',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_admin_redirige_a_productos(): void
    {
        $admin = User::factory()->create([
            'email' => 'duena@ejemplo.com',
            'password' => 'secreto12',
            'is_admin' => true,
        ]);

        $this->post('/admin/login', [
            'email' => 'duena@ejemplo.com',
            'password' => 'secreto12',
        ])->assertRedirect(route('admin.products.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_create_crea_usuario_admin(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Dueña',
            '--email' => 'admin@ejemplo.com',
            '--password' => 'secreto12',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@ejemplo.com',
            'is_admin' => true,
        ]);
    }

    public function test_admin_create_falla_con_email_duplicado(): void
    {
        User::factory()->create(['email' => 'admin@ejemplo.com']);

        $this->artisan('admin:create', [
            '--name' => 'Otra',
            '--email' => 'admin@ejemplo.com',
            '--password' => 'secreto12',
        ])->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'admin@ejemplo.com')->count());
    }
}

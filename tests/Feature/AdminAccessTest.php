<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin/productos')
            ->assertForbidden();
    }

    public function test_admin_ve_listado_de_productos(): void
    {
        $admin = User::factory()->admin()->create();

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
        $admin = User::factory()->admin()->create([
            'email' => 'duena@ejemplo.com',
            'password' => 'secreto12',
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
        ])->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'secreto12')
            ->assertSuccessful();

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
        ])->expectsQuestion('Contraseña (mínimo 8 caracteres)', 'secreto12')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('email', 'admin@ejemplo.com')->count());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function escriturasAdmin(): array
    {
        return [
            'crear producto' => ['post', '/admin/productos'],
            'editar producto' => ['put', '/admin/productos/1'],
            'borrar producto' => ['delete', '/admin/productos/1'],
            'crear variante' => ['post', '/admin/productos/1/variantes'],
            'editar variante' => ['put', '/admin/productos/1/variantes/1'],
            'borrar variante' => ['delete', '/admin/productos/1/variantes/1'],
            'stock de variante' => ['patch', '/admin/productos/1/variantes/1/stock'],
            'estado de pedido' => ['patch', '/admin/pedidos/1/estado'],
            'nota de pedido' => ['patch', '/admin/pedidos/1/nota'],
            'ajustes' => ['put', '/admin/ajustes'],
            'logout' => ['post', '/admin/logout'],
        ];
    }

    #[DataProvider('escriturasAdmin')]
    public function test_visitante_no_puede_escribir_en_admin(string $method, string $uri): void
    {
        $response = $this->{$method}($uri);

        $response->assertRedirect('/admin/login');
    }

    #[DataProvider('escriturasAdmin')]
    public function test_cliente_no_admin_no_puede_escribir_en_admin(string $method, string $uri): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->{$method}($uri)->assertForbidden();
    }

    public function test_variante_de_otro_producto_da_404(): void
    {
        $admin = User::factory()->admin()->create();
        [$a, $b] = Product::query()->limit(2)->get()->all();
        $variantDeB = $b->variants()->firstOrFail();

        $this->actingAs($admin)
            ->patch("/admin/productos/{$a->id}/variantes/{$variantDeB->id}/stock", ['stock' => 3])
            ->assertNotFound();

        $this->actingAs($admin)
            ->delete("/admin/productos/{$a->id}/variantes/{$variantDeB->id}")
            ->assertNotFound();
    }

    public function test_is_admin_no_se_asigna_en_masa(): void
    {
        $user = User::query()->create([
            'name' => 'Intruso',
            'email' => 'intruso@ejemplo.com',
            'password' => 'secreto12',
            'is_admin' => true,
        ]);

        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_login_se_bloquea_con_429_tras_el_limite(): void
    {
        User::factory()->create(['email' => 'duena@ejemplo.com', 'password' => 'secreto12']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'duena@ejemplo.com',
                'password' => 'incorrecta',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', [
            'email' => 'duena@ejemplo.com',
            'password' => 'incorrecta',
        ])->assertStatus(429);

        // Otro email desde la misma IP no queda bloqueado.
        $this->post('/admin/login', [
            'email' => 'otra@ejemplo.com',
            'password' => 'incorrecta',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_valido_funciona_con_el_limiter_por_email_e_ip(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'duena@ejemplo.com', 'password' => 'secreto12']);

        $this->post('/admin/login', ['email' => 'duena@ejemplo.com', 'password' => 'mala'])
            ->assertSessionHasErrors('email');

        $this->post('/admin/login', ['email' => 'duena@ejemplo.com', 'password' => 'secreto12'])
            ->assertRedirect(route('admin.products.index'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_respuestas_incluyen_headers_de_seguridad(): void
    {
        $this->get('/admin/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');
    }
}

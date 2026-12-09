<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_crea_y_edita_producto(): void
    {
        $type = ProductType::query()->where('code', 'remera')->firstOrFail();

        $this->actingAs($this->admin)
            ->post('/admin/productos', [
                'product_type_id' => $type->id,
                'name' => 'Remera oversize',
                'description' => 'Corte amplio',
                'active' => true,
                'weight_grams' => 200,
                'width_cm' => 50,
                'height_cm' => 70,
            ])
            ->assertRedirect();

        $product = Product::query()->where('name', 'Remera oversize')->firstOrFail();

        $this->actingAs($this->admin)
            ->get("/admin/productos/{$product->id}/edit")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Products/Form')
                ->where('product.name', 'Remera oversize')
                ->where('product.productTypeId', $type->id));

        $this->actingAs($this->admin)
            ->put("/admin/productos/{$product->id}", [
                'product_type_id' => $type->id,
                'name' => 'Remera oversize v2',
                'description' => 'Corte amplio',
                'active' => true,
                'weight_grams' => 210,
                'width_cm' => 50,
                'height_cm' => 70,
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Remera oversize v2',
            'weight_grams' => 210,
        ]);
    }

    public function test_admin_crea_variante_y_rechaza_talle_invalido(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/productos/{$product->id}/variantes", [
                'size' => 'M',
                'color' => 'Rojo',
                'stock' => 3,
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Rojo',
            'stock' => 3,
        ]);

        $this->actingAs($this->admin)
            ->post("/admin/productos/{$product->id}/variantes", [
                'size' => 'XS',
                'color' => 'Azul',
                'stock' => 1,
            ])
            ->assertSessionHasErrors('size');
    }

    public function test_variante_duplicada_por_talle_y_color_da_422(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();

        $existing = $product->variants()->firstOrFail();

        $this->actingAs($this->admin)
            ->post("/admin/productos/{$product->id}/variantes", [
                'size' => $existing->size,
                'color' => $existing->color,
                'stock' => 1,
            ])
            ->assertSessionHasErrors('size');
    }

    public function test_editar_con_descripcion_de_mas_de_5000_falla(): void
    {
        $product = Product::query()->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/admin/productos/{$product->id}", [
                'product_type_id' => $product->product_type_id,
                'name' => $product->name,
                'description' => str_repeat('a', 5001),
                'active' => true,
            ])
            ->assertSessionHasErrors('description');
    }

    public function test_per_page_fuera_de_rango_da_422(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/productos?per_page=9')
            ->assertSessionHasErrors('per_page');

        $this->actingAs($this->admin)
            ->get('/admin/productos?per_page=51')
            ->assertSessionHasErrors('per_page');
    }

    public function test_cliente_no_admin_no_crea_producto(): void
    {
        $client = User::factory()->create();
        $type = ProductType::query()->firstOrFail();

        $this->actingAs($client)
            ->post('/admin/productos', [
                'product_type_id' => $type->id,
                'name' => 'Hack',
                'description' => null,
                'active' => true,
            ])
            ->assertForbidden();
    }

    public function test_producto_con_order_items_se_desactiva_al_borrar(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $this->attachOrderItem($variant);

        $this->actingAs($this->admin)
            ->delete("/admin/productos/{$product->id}")
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('desactivado');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'active' => false,
        ]);
    }

    public function test_producto_sin_pedidos_se_borra(): void
    {
        $type = ProductType::query()->where('code', 'remera')->firstOrFail();
        $product = Product::query()->create([
            'product_type_id' => $type->id,
            'name' => 'Temporal',
            'active' => true,
        ]);

        $this->actingAs($this->admin)
            ->delete("/admin/productos/{$product->id}")
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_variante_referenciada_no_se_borra(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $this->attachOrderItem($variant);

        $this->actingAs($this->admin)
            ->delete("/admin/productos/{$product->id}/variantes/{$variant->id}")
            ->assertSessionHasErrors('variant');

        $this->assertDatabaseHas('product_variants', ['id' => $variant->id]);
    }

    public function test_variante_de_otro_producto_da_404(): void
    {
        $remera = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $buzo = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'buzo_redondo'))
            ->firstOrFail();
        $variantBuzo = $buzo->variants()->firstOrFail();

        $this->actingAs($this->admin)
            ->put("/admin/productos/{$remera->id}/variantes/{$variantBuzo->id}", [
                'size' => 'M',
                'color' => 'Negro',
            ])
            ->assertNotFound();
    }

    private function attachOrderItem(ProductVariant $variant): void
    {
        $order = new Order;
        $order->forceFill([
            'public_token' => (string) Str::uuid(),
            'status' => OrderStatus::Paid,
            'subtotal' => 20000,
            'shipping_cost' => 0,
            'total' => 20000,
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.com',
            'phone' => '1111111111',
            'shipping_method' => 'domicilio',
            'postal_code' => '1416',
            'province' => 'C',
            'city' => 'CABA',
            'street' => 'Falsa',
            'street_number' => '123',
            'needs_review' => false,
        ]);
        $order->save();

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'name' => $variant->product->name,
            'size' => $variant->size,
            'color' => $variant->color,
            'unit_price' => 20000,
            'quantity' => 1,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductType;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
    }

    public function test_index_lista_tipos_con_from_price_y_productos_activos(): void
    {
        $this->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Catalog/Index')
                ->has('types', 6)
                ->where('types.0.code', 'remera')
                ->where('types.0.fromPrice', 20000)
                ->has('types.0.products', 1)
                ->where('types.0.products.0.name', 'Remera')
                ->where('types.3.code', 'gorra_trucker')
                ->where('types.3.fromPrice', 8000)
                ->where('types.4.code', 'gorra_gabardina')
                ->where('types.4.fromPrice', 17000));
    }

    public function test_show_devuelve_producto_variantes_y_width_cm(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();

        $this->get("/catalogo/{$product->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Catalog/Show')
                ->where('product.id', $product->id)
                ->where('product.typeCode', 'remera')
                ->where('product.customizable', true)
                ->where('product.allowsMultiplePrints', true)
                ->where('product.widthCm', 15)
                ->has('variants', 12)
                ->where('variants.0.stock', 5));
    }

    public function test_show_cubrecalzado_no_es_personalizable(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'cubrecalzado'))
            ->firstOrFail();

        $this->get("/catalogo/{$product->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('product.typeCode', 'cubrecalzado')
                ->where('product.customizable', false)
                ->where('product.allowsMultiplePrints', false)
                ->where('product.widthCm', 30));
    }

    public function test_show_usa_width_cm_de_la_columna_si_existe(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();

        $product->update(['width_cm' => 48]);

        $this->get("/catalogo/{$product->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('product.widthCm', 48));
    }

    public function test_producto_inactivo_responde_404(): void
    {
        $product = Product::query()->firstOrFail();
        $product->update(['active' => false]);

        $this->get("/catalogo/{$product->id}")->assertNotFound();
    }

    public function test_index_sin_productos_activos_sigue_respondiendo(): void
    {
        Product::query()->update(['active' => false]);

        $this->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Catalog/Index')
                ->has('types', 6)
                ->where('types.0.products', [])
                ->where('types.1.products', [])
                ->where('types.2.products', [])
                ->where('types.3.products', [])
                ->where('types.4.products', [])
                ->where('types.5.products', []));
    }

    public function test_index_filtra_productos_por_nombre(): void
    {
        $this->get('/catalogo?q=gorra')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('query', 'gorra')
                ->where('types.0.products', [])
                ->has('types.3.products', 1)
                ->where('types.3.products.0.name', 'Gorra trucker')
                ->has('types.4.products', 1)
                ->where('types.4.products.0.name', 'Gorra gabardina')
                ->where('types.5.products', []));
    }

    public function test_index_busqueda_vacia_no_filtra(): void
    {
        $this->get('/catalogo?q=')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('query', '')
                ->has('types.0.products', 1));
    }

    public function test_index_escapa_comodines_de_la_busqueda(): void
    {
        $this->get('/catalogo?q='.urlencode('%'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('query', '%')
                ->where('types.0.products', [])
                ->where('types.3.products', []));
    }

    public function test_from_price_sigue_el_base_price_del_tipo(): void
    {
        ProductType::where('code', 'buzo_capucha')->update(['base_price' => 40000]);

        $this->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('types.2.code', 'buzo_capucha')
                ->where('types.2.fromPrice', 40000));
    }
}

<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\UpdateVariantStockRequest;
use App\Models\PrintSize;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_el_seeder_carga_tipos_tamanios_y_variantes(): void
    {
        $this->assertSame(6, ProductType::count());
        $this->assertSame(5, PrintSize::count());
        $this->assertSame(42, ProductVariant::count());

        $trucker = ProductType::where('code', 'gorra_trucker')->firstOrFail();
        $this->assertSame(8000, $trucker->base_price);
        $this->assertSame(7000, $trucker->print_flat_surcharge);
        $this->assertTrue($trucker->allows_multiple_prints);

        $gabardina = ProductType::where('code', 'gorra_gabardina')->firstOrFail();
        $this->assertSame(17000, $gabardina->base_price);
        $this->assertSame(4000, $gabardina->print_flat_surcharge);

        $remera = Product::whereHas('productType', fn ($q) => $q->where('code', 'remera'))->firstOrFail();
        $this->assertSame(30, $remera->weight_grams);
        $this->assertSame(15, $remera->width_cm);
        $this->assertSame(20, $remera->height_cm);
    }

    public function test_cubrecalzado_no_es_personalizable(): void
    {
        $tipo = ProductType::where('code', 'cubrecalzado')->firstOrFail();

        $this->assertFalse($tipo->customizable);
        $this->assertFalse($tipo->allows_multiple_prints);
    }

    public function test_reglas_de_tamanio_por_zona(): void
    {
        $grande = PrintSize::where('code', '40x50')->firstOrFail();
        $this->assertFalse($grande->allowed_front);
        $this->assertTrue($grande->allowed_back);

        $conManga = PrintSize::where('allowed_sleeve', true)->orderBy('id')->pluck('code')->all();
        $this->assertSame(['10cm', '35x10'], $conManga);
    }

    public function test_la_base_rechaza_stock_negativo(): void
    {
        $variante = ProductVariant::firstOrFail();

        $this->expectException(QueryException::class);

        $variante->update(['stock' => -1]);
    }

    public function test_la_base_rechaza_variante_duplicada(): void
    {
        $existente = ProductVariant::firstOrFail();

        $this->expectException(QueryException::class);

        ProductVariant::create([
            'product_id' => $existente->product_id,
            'size' => $existente->size,
            'color' => $existente->color,
            'stock' => 1,
        ]);
    }

    public function test_producto_con_todo_el_stock_en_cero_esta_sin_stock(): void
    {
        $producto = Product::firstOrFail();

        $producto->variants()->update(['stock' => 0]);

        $sinStock = Product::withoutStock()->pluck('id')->all();

        $this->assertSame([$producto->id], $sinStock);
    }

    public function test_is_in_stock_depende_del_stock(): void
    {
        $variante = ProductVariant::firstOrFail();

        $variante->update(['stock' => 0]);
        $this->assertFalse($variante->isInStock());

        $variante->update(['stock' => 1]);
        $this->assertTrue($variante->isInStock());
    }

    public function test_validacion_de_stock_acepta_cero_y_rechaza_negativos_y_decimales(): void
    {
        $reglas = (new UpdateVariantStockRequest)->rules();

        $this->assertFalse(Validator::make(['stock' => 0], $reglas)->fails());
        $this->assertTrue(Validator::make(['stock' => -1], $reglas)->fails());
        $this->assertTrue(Validator::make(['stock' => 1.5], $reglas)->fails());
        $this->assertTrue(Validator::make([], $reglas)->fails());
    }

    public function test_la_base_rechaza_precio_base_negativo(): void
    {
        $this->expectException(QueryException::class);

        ProductType::where('code', 'remera')->update(['base_price' => -1]);
    }

    public function test_la_base_rechaza_recargo_negativo(): void
    {
        $this->expectException(QueryException::class);

        PrintSize::where('code', '10cm')->update(['surcharge' => -1]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\PrintSize;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->assertSame(5, ProductType::count());
        $this->assertSame(4, PrintSize::count());
        $this->assertSame(40, ProductVariant::count());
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

        $conManga = PrintSize::where('allowed_sleeve', true)->pluck('code')->all();
        $this->assertSame(['10cm'], $conManga);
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

        $sinStock = Product::whereDoesntHave('variants', fn ($q) => $q->where('stock', '>', 0))
            ->pluck('id')
            ->all();

        $this->assertSame([$producto->id], $sinStock);
    }
}

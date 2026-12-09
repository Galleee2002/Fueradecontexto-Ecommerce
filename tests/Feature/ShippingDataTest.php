<?php

namespace Tests\Feature;

use App\Exceptions\ShippingDataMissingException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Shipping\MiCorreoShippingPricer;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.micorreo.base_url' => 'https://micorreo.test/v1',
            'services.micorreo.user' => 'user',
            'services.micorreo.password' => 'pass',
            'services.micorreo.customer_id' => '0001',
        ]);
        Cache::flush();
        $this->seed(CatalogSeeder::class);
    }

    private function cubrecalzado(): ProductVariant
    {
        return ProductVariant::query()
            ->whereHas('product.productType', fn ($q) => $q->where('code', 'cubrecalzado'))
            ->firstOrFail();
    }

    public function test_cubrecalzado_sin_datos_lanza_excepcion_sin_llamar_a_la_api(): void
    {
        Http::fake();

        $item = ['variant_id' => $this->cubrecalzado()->id, 'quantity' => 2];

        try {
            app(MiCorreoShippingPricer::class)->quote('5000', [$item]);
            $this->fail('Debió lanzar ShippingDataMissingException.');
        } catch (ShippingDataMissingException $e) {
            $this->assertStringContainsString('Cubrecalzado', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_cubrecalzado_con_datos_cotiza(): void
    {
        $variant = $this->cubrecalzado();
        Product::query()->whereKey($variant->product_id)
            ->update(['weight_grams' => 100, 'width_cm' => 20, 'height_cm' => 25, 'length_cm' => 8]);

        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/rates' => Http::response(['rates' => [['deliveredType' => 'D', 'price' => 6000, 'deliveryTimeMin' => 3, 'deliveryTimeMax' => 6]]]),
        ]);

        $options = app(MiCorreoShippingPricer::class)
            ->quote('5000', [['variant_id' => $variant->id, 'quantity' => 2]]);

        $this->assertSame(6000, $options[0]->price);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/rates')
            && $r['dimensions'] === ['weight' => 200, 'height' => 25, 'width' => 20, 'length' => 16]);
    }

    public function test_un_item_sin_grosor_tambien_falla(): void
    {
        Http::fake();

        $variant = ProductVariant::query()->with('product')->whereHas('product.productType', fn ($q) => $q->where('code', 'remera'))->firstOrFail();

        $this->expectException(ShippingDataMissingException::class);

        app(MiCorreoShippingPricer::class)->quote('5000', [['variant_id' => $variant->id, 'quantity' => 1]]);
    }
}

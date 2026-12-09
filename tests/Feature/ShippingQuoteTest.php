<?php

namespace Tests\Feature;

use App\Contracts\ShippingPricer;
use App\Data\ShippingOption;
use App\Exceptions\MiCorreoException;
use App\Models\ProductVariant;
use App\Services\PricingService;
use App\Services\Shipping\BranchLocator;
use App\Services\Shipping\FakeShippingPricer;
use App\Services\Shipping\MiCorreoShippingPricer;
use App\Support\ProvinciasCorreo;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShippingQuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.micorreo.base_url' => 'https://micorreo.test/v1',
            'services.micorreo.user' => 'usuario-ficticio',
            'services.micorreo.password' => 'clave-ficticia',
            'services.micorreo.customer_id' => 'cliente-test',
            'services.micorreo.origin_postal_code' => '1416',
            'services.micorreo.token_cache_ttl' => 7200,
        ]);
        Cache::flush();

        $this->seed(CatalogSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    private function variante(): ProductVariant
    {
        $variant = ProductVariant::query()->with('product')
            ->whereHas('product.productType', fn ($q) => $q->where('code', 'remera'))->firstOrFail();
        $variant->product->forceFill(['weight_grams' => 30, 'width_cm' => 15, 'height_cm' => 20, 'length_cm' => 3])->save();

        return $variant;
    }

    /**
     * @param  array<int, array<string, mixed>>  $agencies
     * @param  array<int, array<string, mixed>>|null  $rates
     */
    private function fakeApi(array $agencies = [], ?array $rates = null): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/agencies*' => Http::response($agencies),
            '*/rates' => Http::response(['rates' => $rates ?? [
                ['deliveredType' => 'D', 'price' => 7000, 'deliveryTimeMin' => '2', 'deliveryTimeMax' => '5'],
                ['deliveredType' => 'S', 'price' => 5000, 'deliveryTimeMin' => '3', 'deliveryTimeMax' => '6'],
            ]]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function agencia(array $override = []): array
    {
        return array_replace_recursive([
            'code' => 'S1',
            'name' => 'Sucursal Uno',
            'status' => 'ACTIVE',
            'services' => ['packageReception' => true, 'pickupAvailability' => false],
            'location' => [
                'address' => ['streetName' => 'Calle Falsa', 'streetNumber' => '123', 'locality' => 'Centro', 'city' => 'Córdoba'],
                'latitude' => '-31.4',
                'longitude' => -64.18,
            ],
        ], $override);
    }

    /**
     * @return list<array{variant_id: int, quantity: int}>
     */
    private function items(): array
    {
        return [['variant_id' => $this->variante()->id, 'quantity' => 1]];
    }

    private function agenciasLlamadas(): int
    {
        return Http::recorded(fn (Request $r) => str_contains($r->url(), '/agencies'))->count();
    }

    public function test_el_fake_devuelve_domicilio_y_sucursal(): void
    {
        config(['services.shipping.fake_price' => 8000]);

        $options = (new FakeShippingPricer)->quote('1416', []);

        $this->assertCount(2, $options);
        $this->assertSame(
            ['method' => 'domicilio', 'price' => 8000, 'min_days' => 4, 'max_days' => 7, 'branches' => []],
            $options[0]->toArray(),
        );
        $this->assertSame('sucursal', $options[1]->method);
        $this->assertSame(['S1'], array_map(fn ($b) => $b->id, $options[1]->branches));
    }

    public function test_metodo_inexistente_da_422_en_shipping_method(): void
    {
        $this->app->instance(ShippingPricer::class, new class implements ShippingPricer
        {
            public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
            {
                return [new ShippingOption('domicilio', 3000, 4, 7)];
            }
        });

        try {
            app(PricingService::class)->quote(
                [['variant_id' => $this->variante()->id, 'quantity' => 1, 'prints' => []]],
                ['postal_code' => '1416', 'method' => 'sucursal'],
            );
            $this->fail('Debió lanzar ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shipping.method', $e->errors());
        }
    }

    public function test_dias_salen_de_la_api(): void
    {
        $this->fakeApi();

        $options = app(MiCorreoShippingPricer::class)->quote('5000', $this->items());

        $this->assertSame(2, $options[0]->minDays);
        $this->assertSame(5, $options[0]->maxDays);
    }

    public function test_sin_plazo_en_la_api_lanza_excepcion(): void
    {
        $this->fakeApi(rates: [['deliveredType' => 'D', 'price' => 7000]]);

        $this->expectException(MiCorreoException::class);
        $this->expectExceptionMessage('no informó el plazo de entrega');

        app(MiCorreoShippingPricer::class)->quote('5000', $this->items());
    }

    public function test_mapea_las_sucursales(): void
    {
        $this->fakeApi([$this->agencia()]);

        $options = app(MiCorreoShippingPricer::class)->quote('5000', $this->items(), ProvinciasCorreo::Cordoba);

        $branch = $options[1]->branches[0];
        $this->assertSame('S1', $branch->id);
        $this->assertSame('Sucursal Uno', $branch->name);
        $this->assertSame('Calle Falsa 123, Centro, Córdoba', $branch->address);
        $this->assertSame(-31.4, $branch->latitude);
        $this->assertSame(-64.18, $branch->longitude);
    }

    public function test_omite_partes_vacias_de_la_direccion(): void
    {
        $this->fakeApi([$this->agencia(['location' => ['address' => ['locality' => '']]])]);

        $branches = app(BranchLocator::class)->branches(ProvinciasCorreo::Cordoba);

        $this->assertSame('Calle Falsa 123, Córdoba', $branches[0]->address);
    }

    public function test_filtra_sucursales_inactivas_o_sin_recepcion(): void
    {
        $this->fakeApi([
            $this->agencia(['code' => 'OK']),
            $this->agencia(['code' => 'INACT', 'status' => 'INACTIVE']),
            $this->agencia(['code' => 'NORECEP', 'services' => ['packageReception' => false]]),
        ]);

        $options = app(MiCorreoShippingPricer::class)->quote('5000', $this->items(), ProvinciasCorreo::Cordoba);

        $this->assertSame(['OK'], array_map(fn ($b) => $b->id, $options[1]->branches));
    }

    public function test_sin_sucursales_no_hay_opcion_sucursal_ni_cotiza_rate_s(): void
    {
        $this->fakeApi([]);

        $options = app(MiCorreoShippingPricer::class)->quote('5000', $this->items(), ProvinciasCorreo::Cordoba);

        $this->assertSame(['domicilio'], array_map(fn ($o) => $o->method, $options));
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/rates') && $r['deliveredType'] === 'S');
    }

    public function test_cpa_deriva_la_provincia(): void
    {
        $this->fakeApi([$this->agencia()]);

        app(MiCorreoShippingPricer::class)->quote('B1636ABC', $this->items(), ProvinciasCorreo::Cordoba);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/agencies') && $r['provinceCode'] === 'B');
    }

    public function test_cp_numerico_usa_la_provincia_informada(): void
    {
        $this->fakeApi([$this->agencia()]);

        app(MiCorreoShippingPricer::class)->quote('5000', $this->items(), ProvinciasCorreo::Cordoba);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/agencies') && $r['provinceCode'] === 'X');
    }

    public function test_cp_numerico_sin_provincia_devuelve_solo_domicilio(): void
    {
        $this->fakeApi([$this->agencia()]);

        $options = app(MiCorreoShippingPricer::class)->quote('5000', $this->items());

        $this->assertSame(['domicilio'], array_map(fn ($o) => $o->method, $options));
        $this->assertSame(0, $this->agenciasLlamadas());
    }
}

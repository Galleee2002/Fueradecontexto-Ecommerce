<?php

namespace Tests\Feature;

use App\Contracts\MercadoPagoGateway;
use App\Contracts\ShippingPricer;
use App\Data\ShippingBranch;
use App\Data\ShippingOption;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\MercadoPago\FakeMercadoPagoGateway;
use App\Support\ProvinciasCorreo;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(SettingsSeeder::class);
        $this->app->instance(MercadoPagoGateway::class, new FakeMercadoPagoGateway);
    }

    public function test_sucursal_de_la_lista_pasa(): void
    {
        $llamadas = 0;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas));
        $this->envioGratisDesde(1_000_000);

        $this->postJson('/checkout', $this->payload('SUC-1'))->assertCreated();

        $this->assertSame(1, $llamadas);
        $this->assertSame(1500, Order::query()->firstOrFail()->shipping_cost);
    }

    public function test_sucursal_inexistente_devuelve_422_sin_pedido(): void
    {
        $llamadas = 0;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas));
        $this->envioGratisDesde(1_000_000);

        $this->postJson('/checkout', $this->payload('NO-EXISTE'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping.branch_id']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_sucursal_con_envio_gratis_valida_igual_la_sucursal(): void
    {
        $llamadas = 0;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas));
        $this->envioGratisDesde(0);

        $this->postJson('/checkout', $this->payload('NO-EXISTE'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping.branch_id']);
        $this->assertSame(1, $llamadas);
        $this->assertSame(0, Order::query()->count());

        $this->postJson('/checkout', $this->payload('SUC-1'))->assertCreated();

        $order = Order::query()->firstOrFail();
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame($order->subtotal, $order->total);
    }

    public function test_domicilio_con_envio_gratis_no_llama_al_pricer(): void
    {
        $llamadas = 0;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas));
        $this->envioGratisDesde(0);

        $payload = $this->payload('SUC-1');
        $payload['shipping'] = [
            'postal_code' => '1416',
            'method' => 'domicilio',
            'province' => 'C',
            'city' => 'CABA',
            'street' => 'Falsa',
            'street_number' => '123',
        ];

        $this->postJson('/checkout', $payload)->assertCreated();

        $this->assertSame(0, $llamadas);
    }

    public function test_la_provincia_elegida_llega_al_pricer(): void
    {
        $pricer = new class implements ShippingPricer
        {
            public ?ProvinciasCorreo $province = null;

            public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
            {
                $this->province = $province;

                return [
                    new ShippingOption('sucursal', 1500, 4, 7, [new ShippingBranch('SUC-1', 'Sucursal Uno', 'Calle 1')]),
                ];
            }
        };
        $this->app->instance(ShippingPricer::class, $pricer);
        $this->envioGratisDesde(1_000_000);

        $payload = $this->payload('SUC-1');
        $payload['shipping']['province'] = 'B';

        $this->postJson('/checkout', $payload)->assertCreated();

        $this->assertSame(ProvinciasCorreo::from('B'), $pricer->province);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $branchId): array
    {
        $variant = ProductVariant::query()
            ->whereHas('product.productType', fn ($q) => $q->where('code', 'cubrecalzado'))
            ->firstOrFail();

        return [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.com',
            'email_confirmation' => 'ana@example.com',
            'phone' => '1111111111',
            'accepted_policies' => true,
            'shipping' => [
                'postal_code' => '1416',
                'method' => 'sucursal',
                'branch_id' => $branchId,
                'branch_name' => 'Sucursal Uno',
            ],
            'items' => [['variant_id' => $variant->id, 'quantity' => 1, 'prints' => []]],
        ];
    }

    private function envioGratisDesde(int $valor): void
    {
        Setting::where('key', 'shipping_free_from')->update(['value' => (string) $valor]);
    }

    private function pricerFake(int &$llamadas): ShippingPricer
    {
        return new class($llamadas) implements ShippingPricer
        {
            public function __construct(private int &$llamadas) {}

            public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
            {
                $this->llamadas++;

                return [
                    new ShippingOption('domicilio', 1500, 4, 7),
                    new ShippingOption('sucursal', 1500, 4, 7, [new ShippingBranch('SUC-1', 'Sucursal Uno', 'Calle 1')]),
                ];
            }
        };
    }
}

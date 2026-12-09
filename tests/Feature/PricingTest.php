<?php

namespace Tests\Feature;

use App\Contracts\ShippingPricer;
use App\Data\ShippingOption;
use App\Http\Requests\CheckoutRequest;
use App\Models\DesignImage;
use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\PricingService;
use App\Support\ProvinciasCorreo;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    public function test_remera_con_dos_estampas_suma_ambos_recargos(): void
    {
        $this->envioGratisDesde(0);

        $variant = $this->variante('remera');
        $base = ProductType::where('code', 'remera')->value('base_price');
        $recargo10 = PrintSize::where('code', '10cm')->value('surcharge');
        $recargo30 = PrintSize::where('code', '30x40')->value('surcharge');

        $quote = app(PricingService::class)->quote([
            [
                'variant_id' => $variant->id,
                'quantity' => 1,
                'prints' => [
                    $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
                    $this->estampa($this->imagenPara('30x40'), 'back_center', '30x40'),
                ],
            ],
        ]);

        $esperado = $base + $recargo10 + $recargo30;

        $this->assertSame($esperado, $quote['items'][0]['unit_price']);
        $this->assertSame($esperado, $quote['subtotal']);
        $this->assertSame(0, $quote['shipping_cost']);
        $this->assertSame($esperado, $quote['total']);
    }

    public function test_producto_inactivo_no_se_puede_cotizar(): void
    {
        $variant = $this->variante('cubrecalzado');
        $variant->product->update(['active' => false]);

        $this->expectException(ValidationException::class);

        app(PricingService::class)->quote([
            ['variant_id' => $variant->id, 'quantity' => 1, 'prints' => []],
        ]);
    }

    public function test_subtotal_suma_unitario_por_cantidad_en_varios_items(): void
    {
        $this->envioGratisDesde(0);

        $remera = $this->variante('remera');
        $cubre = $this->variante('cubrecalzado');
        $baseRemera = ProductType::where('code', 'remera')->value('base_price');
        $baseCubre = ProductType::where('code', 'cubrecalzado')->value('base_price');
        $recargo = PrintSize::where('code', '10cm')->value('surcharge');

        $quote = app(PricingService::class)->quote([
            [
                'variant_id' => $remera->id,
                'quantity' => 2,
                'prints' => [
                    $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
                ],
            ],
            [
                'variant_id' => $cubre->id,
                'quantity' => 1,
                'prints' => [],
            ],
        ]);

        $lineRemera = ($baseRemera + $recargo) * 2;
        $lineCubre = $baseCubre;
        $subtotal = $lineRemera + $lineCubre;

        $this->assertSame($lineRemera, $quote['items'][0]['line_total']);
        $this->assertSame($lineCubre, $quote['items'][1]['line_total']);
        $this->assertSame($subtotal, $quote['subtotal']);
    }

    public function test_cubrecalzado_sin_estampas_usa_precio_base(): void
    {
        $this->envioGratisDesde(0);

        $variant = $this->variante('cubrecalzado');
        $base = ProductType::where('code', 'cubrecalzado')->value('base_price');

        $quote = app(PricingService::class)->quote([
            [
                'variant_id' => $variant->id,
                'quantity' => 1,
                'prints' => [],
            ],
        ]);

        $this->assertSame($base, $quote['items'][0]['unit_price']);
        $this->assertSame($base, $quote['subtotal']);
    }

    public function test_gorra_usa_recargo_fijo_con_o_sin_estampa(): void
    {
        $this->envioGratisDesde(0);

        $trucker = $this->variante('gorra_trucker');
        $tipo = ProductType::where('code', 'gorra_trucker')->firstOrFail();

        $sin = app(PricingService::class)->quote([
            ['variant_id' => $trucker->id, 'quantity' => 1, 'prints' => []],
        ]);
        $this->assertSame(8000, $sin['items'][0]['unit_price']);

        $con = app(PricingService::class)->quote([
            [
                'variant_id' => $trucker->id,
                'quantity' => 1,
                'prints' => [
                    $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
                    $this->estampa($this->imagenPara('10cm'), 'back_center', '10cm'),
                ],
            ],
        ]);
        // Recargo fijo una vez: no suma print_sizes ni multiplica por cantidad de estampas.
        $this->assertSame(
            $tipo->base_price + $tipo->print_flat_surcharge,
            $con['items'][0]['unit_price'],
        );
        $this->assertSame(15000, $con['items'][0]['unit_price']);

        $gabardina = $this->variante('gorra_gabardina');
        $conGabardina = app(PricingService::class)->quote([
            [
                'variant_id' => $gabardina->id,
                'quantity' => 1,
                'prints' => [
                    $this->estampa($this->imagenPara('10cm'), 'front_center', '10cm'),
                ],
            ],
        ]);
        $this->assertSame(21000, $conGabardina['items'][0]['unit_price']);
    }

    public function test_subtotal_en_umbral_da_envio_cero_sin_llamar_pricer(): void
    {
        $llamadas = 0;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas, 9999));

        $variant = $this->variante('remera');
        $base = (int) ProductType::where('code', 'remera')->value('base_price');
        $freeFrom = Setting::integer('shipping_free_from');
        $quantity = (int) ceil($freeFrom / $base);

        $quote = app(PricingService::class)->quote([
            [
                'variant_id' => $variant->id,
                'quantity' => $quantity,
                'prints' => [],
            ],
        ]);

        $this->assertGreaterThanOrEqual($freeFrom, $quote['subtotal']);
        $this->assertSame(0, $quote['shipping_cost']);
        $this->assertSame($quote['subtotal'], $quote['total']);
        $this->assertSame(0, $llamadas);
    }

    public function test_subtotal_bajo_umbral_llama_al_pricer(): void
    {
        $llamadas = 0;
        $tarifa = 3500;
        $this->app->instance(ShippingPricer::class, $this->pricerFake($llamadas, $tarifa));

        $variant = $this->variante('remera');
        $base = (int) ProductType::where('code', 'remera')->value('base_price');
        $freeFrom = Setting::integer('shipping_free_from');
        $this->assertLessThan($freeFrom, $base);

        $quote = app(PricingService::class)->quote(
            [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                    'prints' => [],
                ],
            ],
            ['postal_code' => '1416', 'method' => 'domicilio'],
        );

        $this->assertSame(1, $llamadas);
        $this->assertSame($tarifa, $quote['shipping_cost']);
        $this->assertSame($base + $tarifa, $quote['total']);
    }

    public function test_cambiar_precio_en_base_afecta_la_siguiente_cotizacion(): void
    {
        $this->envioGratisDesde(0);
        $variant = $this->variante('remera');

        $antes = app(PricingService::class)->quote([
            ['variant_id' => $variant->id, 'quantity' => 1, 'prints' => []],
        ]);

        ProductType::where('code', 'remera')->update(['base_price' => 25000]);

        $despues = app(PricingService::class)->quote([
            ['variant_id' => $variant->id, 'quantity' => 1, 'prints' => []],
        ]);

        $this->assertSame(20000, $antes['items'][0]['unit_price']);
        $this->assertSame(25000, $despues['items'][0]['unit_price']);

        // Umbral más alto que el subtotal: sin shipping responde 422.
        $this->envioGratisDesde(30000);
        try {
            app(PricingService::class)->quote([
                ['variant_id' => $variant->id, 'quantity' => 1, 'prints' => []],
            ]);
            $this->fail('Debía exigir datos de envío bajo el umbral.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('shipping.postal_code', $e->errors());
        }
    }

    public function test_checkout_request_rechaza_campos_de_precio(): void
    {
        $variant = $this->variante('remera');

        $request = CheckoutRequest::create('/checkout', 'POST', array_merge($this->checkoutCliente(), [
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                    'prints' => [],
                    'unit_price' => 1,
                ],
            ],
            'subtotal' => 1,
        ]));
        $request->setContainer($this->app)->setRedirector($this->app->make('redirect'));

        try {
            $request->validateResolved();
            $this->fail('Debía rechazar campos de precio.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('subtotal', $e->errors());
            $this->assertArrayHasKey('items.0.unit_price', $e->errors());
        }
    }

    public function test_checkout_request_acepta_carrito_sin_precios(): void
    {
        $variant = $this->variante('cubrecalzado');

        $request = CheckoutRequest::create('/checkout', 'POST', array_merge($this->checkoutCliente(), [
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                    'prints' => [],
                ],
            ],
        ]));
        $request->setContainer($this->app)->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        $this->assertTrue(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutCliente(): array
    {
        return [
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.com',
            'email_confirmation' => 'ana@example.com',
            'phone' => '1111111111',
            'accepted_policies' => true,
            'shipping' => [
                'postal_code' => '1416',
                'method' => 'domicilio',
                'province' => 'C',
                'city' => 'CABA',
                'street' => 'Falsa',
                'street_number' => '123',
            ],
        ];
    }

    private function envioGratisDesde(int $valor): void
    {
        Setting::where('key', 'shipping_free_from')->update(['value' => (string) $valor]);
    }

    private function pricerFake(int &$llamadas, int $tarifa): ShippingPricer
    {
        return new class($llamadas, $tarifa) implements ShippingPricer
        {
            public function __construct(private int &$llamadas, private int $tarifa) {}

            public function quote(string $postalCode, array $items, ?ProvinciasCorreo $province = null): array
            {
                $this->llamadas++;

                return [
                    new ShippingOption('domicilio', $this->tarifa, 4, 7),
                    new ShippingOption('sucursal', $this->tarifa, 4, 7),
                ];
            }
        };
    }

    private function variante(string $tipo): ProductVariant
    {
        return ProductVariant::query()
            ->whereHas('product.productType', fn ($q) => $q->where('code', $tipo))
            ->firstOrFail();
    }

    private function imagenPara(string $code): DesignImage
    {
        [$ancho, $alto] = PrintSize::where('code', $code)->firstOrFail()
            ->minPixels((int) config('configurador.min_dpi'));

        return DesignImage::create([
            'path' => 'design-images/'.fake()->uuid().'.png',
            'width_px' => $ancho,
            'height_px' => $alto,
            'expires_at' => now()->addHour(),
        ]);
    }

    /**
     * @return array{zone: string, print_size_code: string, design_image_id: string, placement: null}
     */
    private function estampa(DesignImage $imagen, string $zone, string $size): array
    {
        return [
            'zone' => $zone,
            'print_size_code' => $size,
            'design_image_id' => $imagen->id,
            'placement' => null,
        ];
    }
}

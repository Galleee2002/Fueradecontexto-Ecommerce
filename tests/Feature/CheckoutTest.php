<?php

namespace Tests\Feature;

use App\Contracts\MercadoPagoGateway;
use App\Enums\OrderStatus;
use App\Exceptions\MercadoPagoPreferenceException;
use App\Models\DesignImage;
use App\Models\Order;
use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\MercadoPago\FakeMercadoPagoGateway;
use App\Support\ProvinciasCorreo;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private FakeMercadoPagoGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
        $this->seed(SettingsSeeder::class);

        $this->gateway = new FakeMercadoPagoGateway;
        $this->app->instance(MercadoPagoGateway::class, $this->gateway);

        Setting::where('key', 'shipping_free_from')->update(['value' => '0']);
    }

    public function test_checkout_crea_pedido_y_devuelve_url(): void
    {
        $variant = $this->variante('remera');
        $imagen = $this->imagenPara('10cm');
        $base = (int) ProductType::where('code', 'remera')->value('base_price');
        $recargo = (int) PrintSize::where('code', '10cm')->value('surcharge');

        $response = $this->postJson('/checkout', $this->payload($variant, $imagen));

        $response->assertCreated()
            ->assertJsonStructure(['checkout_url', 'public_token']);

        $order = Order::query()->where('public_token', $response->json('public_token'))->firstOrFail();

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame($base + $recargo, $order->items()->first()->unit_price);
        $this->assertNull($imagen->fresh()->expires_at);
        $this->assertStringContainsString('pref_id=fake', $response->json('checkout_url'));
    }

    public function test_checkout_rechaza_precios_del_cliente(): void
    {
        $variant = $this->variante('cubrecalzado');

        $this->postJson('/checkout', array_merge($this->payloadBase($variant), [
            'subtotal' => 1,
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                    'prints' => [],
                    'unit_price' => 1,
                ],
            ],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['subtotal', 'items.0.unit_price']);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_datos_incompletos_no_crea_pedido(): void
    {
        $variant = $this->variante('cubrecalzado');

        $this->postJson('/checkout', [
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                    'prints' => [],
                ],
            ],
        ])->assertUnprocessable();

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_sin_token_responde_503_sin_pedido(): void
    {
        config(['services.mercadopago.access_token' => '']);

        $variant = $this->variante('cubrecalzado');

        $this->postJson('/checkout', $this->payloadBase($variant))
            ->assertStatus(503);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_checkout_falla_preferencia_cancela_pedido(): void
    {
        $this->gateway->createError = new MercadoPagoPreferenceException('boom');

        $variant = $this->variante('cubrecalzado');

        $this->postJson('/checkout', $this->payloadBase($variant))
            ->assertStatus(502);

        $order = Order::query()->firstOrFail();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
    }

    public function test_reintento_crea_nueva_url_sin_duplicar_pedido(): void
    {
        $variant = $this->variante('cubrecalzado');

        $first = $this->postJson('/checkout', $this->payloadBase($variant))->assertCreated();
        $token = $first->json('public_token');

        $this->gateway->checkoutUrl = 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=retry';

        $retry = $this->postJson("/checkout/{$token}/reintentar")->assertCreated();

        $this->assertSame(1, Order::query()->count());
        $this->assertStringContainsString('pref_id=retry', $retry->json('checkout_url'));
        $this->assertSame($token, $retry->json('public_token'));
        $this->assertSame(OrderStatus::PendingPayment, Order::query()->first()->status);
    }

    public function test_paginas_de_retorno_leen_estado_real(): void
    {
        $variant = $this->variante('cubrecalzado');
        $created = $this->postJson('/checkout', $this->payloadBase($variant))->assertCreated();
        $token = $created->json('public_token');

        $this->get("/checkout/aprobado?token={$token}&collection_status=approved")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout/Approved')
                ->where('order.publicToken', $token)
                ->where('order.status', 'pending_payment'));

        $this->get("/checkout/pendiente?token={$token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout/Pending')
                ->where('order.status', 'pending_payment'));

        $this->get("/checkout/error?token={$token}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Checkout/Error')
                ->where('order.status', 'pending_payment'));

        $this->get('/checkout/aprobado?token=00000000-0000-0000-0000-000000000000')
            ->assertNotFound();
    }

    public function test_provincia_invalida_devuelve_422_sin_pedido(): void
    {
        $variant = $this->variante('cubrecalzado');
        $payload = $this->payloadBase($variant);

        foreach (['CABA', 'I', 'ZZ', 'c'] as $invalida) {
            $payload['shipping']['province'] = $invalida;

            $this->postJson('/checkout', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['shipping.province']);
        }

        $this->assertSame(0, Order::query()->count());
    }

    public function test_provincia_valida_se_guarda_como_codigo(): void
    {
        $variant = $this->variante('cubrecalzado');
        $payload = $this->payloadBase($variant);
        $payload['shipping']['province'] = 'X';

        $response = $this->postJson('/checkout', $payload)->assertCreated();

        $order = Order::query()->where('public_token', $response->json('public_token'))->firstOrFail();
        $this->assertSame('X', $order->province);
        $this->assertSame('Córdoba', ProvinciasCorreo::from($order->province)->label());
    }

    public function test_domicilio_exige_provincia(): void
    {
        $variant = $this->variante('cubrecalzado');
        $payload = $this->payloadBase($variant);
        unset($payload['shipping']['province']);

        $this->postJson('/checkout', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping.province']);
    }

    public function test_sucursal_no_pide_provincia(): void
    {
        $variant = $this->variante('cubrecalzado');
        $payload = $this->payloadBase($variant);
        $payload['shipping'] = [
            'postal_code' => '1416',
            'method' => 'sucursal',
            'branch_id' => 'S1',
            'branch_name' => 'Sucursal Centro',
        ];

        $response = $this->postJson('/checkout', $payload)->assertCreated();

        $this->assertNull(Order::query()->where('public_token', $response->json('public_token'))->value('province'));
    }

    public function test_piso_se_guarda_en_domicilio_y_se_ignora_en_sucursal(): void
    {
        $variant = $this->variante('cubrecalzado');
        $payload = $this->payloadBase($variant);
        $payload['shipping']['floor'] = '3';

        $response = $this->postJson('/checkout', $payload)->assertCreated();
        $this->assertSame('3', Order::query()->where('public_token', $response->json('public_token'))->value('floor'));

        $payload['shipping'] = [
            'postal_code' => '1416',
            'method' => 'sucursal',
            'branch_id' => 'S1',
            'branch_name' => 'Sucursal Centro',
            'floor' => '3',
        ];

        $response = $this->postJson('/checkout', $payload)->assertCreated();
        $this->assertNull(Order::query()->where('public_token', $response->json('public_token'))->value('floor'));
    }

    public function test_rechaza_imagen_ya_reclamada(): void
    {
        $variant = $this->variante('remera');
        $imagen = $this->imagenPara('10cm');
        $imagen->update(['expires_at' => null]);

        $this->postJson('/checkout', $this->payload($variant, $imagen))
            ->assertUnprocessable();

        $this->assertSame(0, Order::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProductVariant $variant, DesignImage $imagen): array
    {
        return array_merge($this->payloadBase($variant, [
            [
                'zone' => 'front_center',
                'print_size_code' => '10cm',
                'design_image_id' => $imagen->id,
                'placement' => null,
            ],
        ]));
    }

    /**
     * @param  array<int, array<string, mixed>>  $prints
     * @return array<string, mixed>
     */
    private function payloadBase(ProductVariant $variant, array $prints = []): array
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
            'items' => [
                [
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                    'prints' => $prints,
                ],
            ],
        ];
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
}

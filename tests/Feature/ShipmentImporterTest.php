<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\MiCorreoException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Services\MiCorreo\MiCorreoClient;
use App\Services\Shipping\ShipmentImporter;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShipmentImporterTest extends TestCase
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
            'services.micorreo.declared_value_mode' => 'order',
        ]);
        Cache::flush();
        $this->seed(CatalogSeeder::class);
    }

    private function pedido(string $method = 'domicilio', OrderStatus $status = OrderStatus::Paid): Order
    {
        $variant = ProductVariant::query()->with('product.productType')
            ->whereHas('product.productType', fn ($q) => $q->where('code', 'remera'))->firstOrFail();
        $variant->product->forceFill(['weight_grams' => 30, 'width_cm' => 15, 'height_cm' => 20, 'length_cm' => 3])->save();

        $order = new Order;
        $order->forceFill([
            'public_token' => (string) Str::uuid(),
            'status' => $status,
            'subtotal' => 26000,
            'shipping_cost' => 0,
            'total' => 26000,
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.com',
            'phone' => '1111111111',
            'shipping_method' => $method,
            'postal_code' => 'B1636ABC',
            'province' => 'B',
            'city' => 'Olivos',
            'street' => 'Falsa',
            'street_number' => '123',
            'apartment' => '4B',
            'branch_id' => $method === 'sucursal' ? 'S1' : null,
            'needs_review' => false,
        ])->save();

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'name' => $variant->product->name,
            'size' => $variant->size,
            'color' => $variant->color,
            'unit_price' => 13000,
            'quantity' => 2,
        ]);

        return $order;
    }

    private function fakeApi(array $import = ['shippingId' => 'envio-test']): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/shipping/import' => Http::response($import),
            '*/shipping/tracking' => Http::response(['events' => [['event' => 'ADMITIDO']]]),
        ]);
    }

    private function enviado(): Request
    {
        return Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/shipping/import'))->first()[0];
    }

    public function test_body_domicilio(): void
    {
        $this->fakeApi();
        $order = $this->pedido();

        $result = app(ShipmentImporter::class)->import($order);

        $this->assertSame('envio-test', $result['shippingId']);
        $body = $this->enviado()->data();
        $this->assertSame('cliente-test', $body['customerId']);
        $this->assertSame($order->public_token, $body['extOrderId']);
        $this->assertSame((string) $order->id, $body['orderNumber']);
        $this->assertSame(['name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '1111111111'], $body['recipient']);
        $this->assertSame('D', $body['shipping']['deliveryType']);
        $this->assertArrayNotHasKey('agency', $body['shipping']);
        $this->assertSame([
            'streetName' => 'Falsa', 'streetNumber' => '123', 'apartment' => '4B',
            'city' => 'Olivos', 'provinceCode' => 'B', 'postalCode' => 'B1636ABC',
        ], $body['shipping']['address']);
        $this->assertSame(60, $body['shipping']['weight']);
        $this->assertSame(6, $body['shipping']['length']);
    }

    public function test_body_domicilio_con_piso(): void
    {
        $this->fakeApi();
        $order = $this->pedido();
        $order->forceFill(['floor' => '3'])->save();

        app(ShipmentImporter::class)->import($order);

        $this->assertSame('3', $this->enviado()->data()['shipping']['address']['floor']);
    }

    public function test_body_sucursal(): void
    {
        $this->fakeApi();

        app(ShipmentImporter::class)->import($this->pedido('sucursal'));

        $shipping = $this->enviado()->data()['shipping'];
        $this->assertSame('S', $shipping['deliveryType']);
        $this->assertSame('S1', $shipping['agency']);
        $this->assertArrayNotHasKey('address', $shipping);
    }

    public function test_declared_value_en_ambos_modos(): void
    {
        $this->fakeApi();
        $order = $this->pedido();

        app(ShipmentImporter::class)->import($order);
        $this->assertSame(26000, $this->enviado()->data()['shipping']['declaredValue']);

        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/shipping/import' => Http::response(['shippingId' => 'x']),
        ]);
        config(['services.micorreo.declared_value_mode' => 'garment']);
        $base = (int) $order->items->first()->variant->product->productType->base_price;

        app(ShipmentImporter::class)->import($order->fresh());
        $this->assertSame($base * 2, $this->enviado()->data()['shipping']['declaredValue']);
    }

    public function test_modo_de_declared_value_invalido_falla(): void
    {
        $this->fakeApi();
        config(['services.micorreo.declared_value_mode' => 'otro']);

        $this->expectException(\RuntimeException::class);

        app(ShipmentImporter::class)->import($this->pedido());
    }

    public function test_duplicado_da_un_mensaje_legible_sin_el_body_crudo(): void
    {
        Http::fake([
            '*/token' => Http::response(['token' => 'tk']),
            '*/shipping/import' => Http::response(['message' => 'La orden ya fue importada. DETALLE-INTERNO'], 409),
        ]);

        try {
            app(ShipmentImporter::class)->import($this->pedido());
            $this->fail('Debió lanzar MiCorreoException.');
        } catch (MiCorreoException $e) {
            $this->assertSame('Este pedido ya fue importado en Correo Argentino.', $e->getMessage());
        }
    }

    public function test_tracking_envia_get_con_cuerpo_y_devuelve_eventos(): void
    {
        $this->fakeApi();

        $result = app(MiCorreoClient::class)->tracking('envio-test');

        $this->assertSame('ADMITIDO', $result['events'][0]['event']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/shipping/tracking')
            && $r->method() === 'GET'
            && json_decode($r->body(), true) === ['shippingId' => 'envio-test']);
    }

    public function test_el_comando_falla_con_el_flag_apagado(): void
    {
        Http::fake();
        config(['services.micorreo.import_enabled' => false]);

        $this->artisan('shipping:import', ['order' => $this->pedido()->id])->assertFailed();

        Http::assertNothingSent();
    }

    public function test_el_comando_importa_un_pedido_pagado_y_rechaza_pendientes(): void
    {
        $this->fakeApi();
        config(['services.micorreo.import_enabled' => true]);

        $this->artisan('shipping:import', ['order' => $this->pedido()->public_token])->assertSuccessful();
        $this->artisan('shipping:import', ['order' => $this->pedido(status: OrderStatus::PendingPayment)->id])->assertFailed();
    }
}

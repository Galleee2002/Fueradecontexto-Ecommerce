<?php

namespace Tests\Feature;

use App\Contracts\MercadoPagoGateway;
use App\Data\MercadoPagoPayment;
use App\Enums\OrderStatus;
use App\Mail\OrderNeedsReview;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\MercadoPago\FakeMercadoPagoGateway;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class MercadoPagoWebhookTest extends TestCase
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

        Mail::fake();
    }

    public function test_pago_aprobado_pasa_a_paid_y_descuenta_stock(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 5, quantity: 2, total: 23000);
        $variant = $order->items()->first()->variant;

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-1',
            status: 'approved',
            transactionAmount: 23000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-1')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame('pay-1', $order->mp_payment_id);
        $this->assertFalse($order->needs_review);
        $this->assertSame(3, $variant->fresh()->stock);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    public function test_mismo_webhook_dos_veces_descuenta_una_sola_vez(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 5, quantity: 1, total: 20000);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-dup',
            status: 'approved',
            transactionAmount: 20000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-dup')->assertOk();
        $this->postWebhook('pay-dup')->assertOk();

        $this->assertSame(4, $order->items()->first()->variant->fresh()->stock);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    public function test_pago_rechazado_no_cambia_estado_ni_stock(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 5, quantity: 1, total: 20000);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-rej',
            status: 'rejected',
            transactionAmount: 20000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-rej')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertNull($order->mp_payment_id);
        $this->assertSame(5, $order->items()->first()->variant->fresh()->stock);
        Mail::assertNothingQueued();
    }

    public function test_firma_invalida_responde_401(): void
    {
        $response = $this->postJson('/webhooks/mercadopago', [
            'type' => 'payment',
            'data' => ['id' => 'pay-1'],
        ], [
            'x-signature' => 'ts=1700000000,v1=deadbeef',
            'x-request-id' => 'req-1',
        ]);

        $response->assertUnauthorized();
    }

    public function test_monto_distinto_marca_needs_review_sin_pagar(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 5, quantity: 1, total: 20000);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-amount',
            status: 'approved',
            transactionAmount: 19999,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-amount')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertTrue($order->needs_review);
        $this->assertNull($order->mp_payment_id);
        $this->assertSame(5, $order->items()->first()->variant->fresh()->stock);
    }

    public function test_stock_insuficiente_paid_con_needs_review_y_mail(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 0, quantity: 1, total: 20000);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-stock',
            status: 'approved',
            transactionAmount: 20000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-stock')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertTrue($order->needs_review);
        $this->assertSame(0, $order->items()->first()->variant->fresh()->stock);
        Mail::assertQueued(OrderNeedsReview::class, 1);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    public function test_variante_repetida_sin_stock_total_queda_paid_con_needs_review(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 5, quantity: 3, total: 20000);
        $first = $order->items->first();
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $first->product_variant_id,
            'name' => $first->name,
            'size' => $first->size,
            'color' => $first->color,
            'unit_price' => 0,
            'quantity' => 3,
        ]);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-repeat',
            status: 'approved',
            transactionAmount: 20000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-repeat')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertTrue($order->needs_review);
        $this->assertSame(5, $first->variant->fresh()->stock);
        Mail::assertQueued(OrderNeedsReview::class, 1);
    }

    public function test_variante_repetida_con_stock_descuenta_la_suma(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment, stock: 6, quantity: 3, total: 20000);
        $first = $order->items->first();
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $first->product_variant_id,
            'name' => $first->name,
            'size' => $first->size,
            'color' => $first->color,
            'unit_price' => 0,
            'quantity' => 3,
        ]);

        $this->gateway->payment = new MercadoPagoPayment(
            id: 'pay-repeat-ok',
            status: 'approved',
            transactionAmount: 20000,
            externalReference: $order->public_token,
        );

        $this->postWebhook('pay-repeat-ok')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertFalse($order->needs_review);
        $this->assertSame(0, $first->variant->fresh()->stock);
    }

    public function test_sin_webhook_secret_responde_503(): void
    {
        config(['services.mercadopago.webhook_secret' => '']);

        $this->postJson('/webhooks/mercadopago', [
            'type' => 'payment',
            'data' => ['id' => 'pay-1'],
        ])->assertStatus(503);
    }

    private function postWebhook(string $paymentId)
    {
        $secret = (string) config('services.mercadopago.webhook_secret');
        $requestId = (string) Str::uuid();
        $ts = (string) time();
        $manifest = "id:{$paymentId};request-id:{$requestId};ts:{$ts};";
        $hash = hash_hmac('sha256', $manifest, $secret);

        return $this->postJson('/webhooks/mercadopago', [
            'type' => 'payment',
            'action' => 'payment.updated',
            'data' => ['id' => $paymentId],
        ], [
            'x-signature' => "ts={$ts},v1={$hash}",
            'x-request-id' => $requestId,
        ]);
    }

    private function makeOrder(OrderStatus $status, int $stock, int $quantity, int $total): Order
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => $stock]);

        $order = new Order;
        $order->forceFill([
            'public_token' => (string) Str::uuid(),
            'status' => $status,
            'subtotal' => $total,
            'shipping_cost' => 0,
            'total' => $total,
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
            'name' => $product->name,
            'size' => $variant->size,
            'color' => $variant->color,
            'unit_price' => $total,
            'quantity' => $quantity,
        ]);

        return $order->fresh(['items.variant']);
    }
}

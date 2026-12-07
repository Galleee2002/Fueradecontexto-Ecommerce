<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderStatusTransition;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\OrderStatusService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private OrderStatusService $statuses;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
        $this->statuses = $this->app->make(OrderStatusService::class);
    }

    public function test_transiciones_validas_y_mail_encolado(): void
    {
        Mail::fake();

        $order = $this->makeOrder(OrderStatus::PendingPayment);

        $this->statuses->transition($order, OrderStatus::Paid);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, fn (OrderStatusChanged $mail) => $mail->status === OrderStatus::Paid);

        $this->statuses->transition($order->fresh(), OrderStatus::InProduction);
        $this->assertSame(OrderStatus::InProduction, $order->fresh()->status);

        $this->statuses->transition($order->fresh(), OrderStatus::Shipped);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        $this->statuses->transition($order->fresh(), OrderStatus::Delivered);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);

        Mail::assertQueued(OrderStatusChanged::class, 4);
    }

    public function test_pending_payment_puede_cancelarse(): void
    {
        Mail::fake();

        $order = $this->makeOrder(OrderStatus::PendingPayment);
        $this->statuses->transition($order, OrderStatus::Cancelled);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    public function test_transicion_invalida_lanza_excepcion(): void
    {
        $order = $this->makeOrder(OrderStatus::Shipped);

        $this->expectException(InvalidOrderStatusTransition::class);
        $this->statuses->transition($order, OrderStatus::Paid);
    }

    public function test_cambiar_precio_base_no_modifica_order_items(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $type = ProductType::query()->where('code', 'remera')->firstOrFail();

        $order = $this->makeOrder(OrderStatus::Paid);
        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'name' => $product->name,
            'size' => $variant->size,
            'color' => $variant->color,
            'unit_price' => 20000,
            'quantity' => 1,
        ]);

        $type->update(['base_price' => 99999]);

        $this->assertSame(20000, $item->fresh()->unit_price);
        $this->assertSame(99999, $type->fresh()->base_price);
    }

    public function test_cancel_unpaid_solo_cancela_mayores_a_24h(): void
    {
        Mail::fake();

        $old = $this->makeOrder(OrderStatus::PendingPayment);
        $old->forceFill(['created_at' => now()->subHours(25)])->save();

        $recent = $this->makeOrder(OrderStatus::PendingPayment);
        $recent->forceFill(['created_at' => now()->subHours(2)])->save();

        $paid = $this->makeOrder(OrderStatus::Paid);
        $paid->forceFill(['created_at' => now()->subHours(48)])->save();

        $this->artisan('orders:cancel-unpaid')
            ->expectsOutput('Cancelados: 1.')
            ->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $old->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $recent->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $paid->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    private function makeOrder(OrderStatus $status): Order
    {
        $order = new Order;
        $order->forceFill([
            'public_token' => (string) Str::uuid(),
            'status' => $status,
            'subtotal' => 20000,
            'shipping_cost' => 0,
            'total' => 20000,
            'first_name' => 'Ana',
            'last_name' => 'Pérez',
            'email' => 'ana@example.com',
            'phone' => '1111111111',
            'shipping_method' => 'domicilio',
            'postal_code' => '1416',
            'province' => 'CABA',
            'city' => 'CABA',
            'street' => 'Falsa',
            'street_number' => '123',
            'needs_review' => false,
        ]);
        $order->save();

        return $order;
    }
}

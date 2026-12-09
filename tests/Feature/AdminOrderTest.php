<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PrintZone;
use App\Mail\OrderStatusChanged;
use App\Models\DesignImage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemPrint;
use App\Models\PrintSize;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_visitante_sin_sesion_redirige_a_login(): void
    {
        $this->get('/admin/pedidos')->assertRedirect(route('admin.login'));
    }

    public function test_usuario_sin_admin_recibe_403(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get('/admin/pedidos')
            ->assertForbidden();
    }

    public function test_per_page_fuera_de_rango_da_422(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/pedidos?per_page=51')
            ->assertSessionHasErrors('per_page');
    }

    public function test_listado_y_detalle_de_pedido(): void
    {
        $order = $this->makeOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->get('/admin/pedidos')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Orders/Index')
                ->has('orders.data', 1)
                ->where('orders.data.0.publicToken', $order->public_token)
                ->where('orders.data.0.status', 'paid'));

        $this->actingAs($this->admin)
            ->get("/admin/pedidos/{$order->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Orders/Show')
                ->where('order.status', 'paid')
                ->where('order.allowedTransitions.0.status', 'in_production')
                ->has('order.items', 1));
    }

    public function test_detalle_incluye_la_url_de_la_estampa(): void
    {
        Storage::fake('s3');

        $order = $this->makeOrder(OrderStatus::Paid);
        $item = $order->items()->firstOrFail();
        $size = PrintSize::query()->where('code', '10cm')->firstOrFail();
        $image = DesignImage::query()->create([
            'path' => 'design-images/estampa.png',
            'width_px' => 591,
            'height_px' => 591,
            'expires_at' => null,
        ]);

        OrderItemPrint::query()->create([
            'order_item_id' => $item->id,
            'print_size_id' => $size->id,
            'design_image_id' => $image->id,
            'zone' => PrintZone::FrontCenter,
            'side' => PrintZone::FrontCenter->side(),
            'placement' => null,
        ]);

        $this->actingAs($this->admin)
            ->get("/admin/pedidos/{$order->id}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('order.items.0.prints.0.url', $image->url())
                ->where('order.items.0.prints.0.widthPx', 591)
                ->where('order.items.0.prints.0.heightPx', 591)
                ->where('order.items.0.prints.0.designImageId', $image->id)
                ->where('order.items.0.prints.0.zone', 'front_center'));
    }

    public function test_cambio_de_estado_valido_encola_mail(): void
    {
        Mail::fake();

        $order = $this->makeOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->patch("/admin/pedidos/{$order->id}/estado", [
                'status' => 'in_production',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame(OrderStatus::InProduction, $order->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, 1);
    }

    public function test_transicion_invalida_da_422(): void
    {
        Mail::fake();

        $order = $this->makeOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->patch("/admin/pedidos/{$order->id}/estado", [
                'status' => 'shipped',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_admin_no_puede_marcar_paid_desde_panel(): void
    {
        $order = $this->makeOrder(OrderStatus::PendingPayment);

        $this->actingAs($this->admin)
            ->from(route('admin.orders.show', $order))
            ->patch("/admin/pedidos/{$order->id}/estado", [
                'status' => 'paid',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_actualiza_nota_interna_sin_cambiar_estado(): void
    {
        Mail::fake();

        $order = $this->makeOrder(OrderStatus::Paid);

        $this->actingAs($this->admin)
            ->patch("/admin/pedidos/{$order->id}/nota", [
                'internal_note' => 'Devolución por error de estampado.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('Devolución por error de estampado.', $order->fresh()->internal_note);
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        Mail::assertNothingQueued();
    }

    private function makeOrder(OrderStatus $status): Order
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();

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
            'unit_price' => 20000,
            'quantity' => 1,
        ]);

        return $order;
    }
}

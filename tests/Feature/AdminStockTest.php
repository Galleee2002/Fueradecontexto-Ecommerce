<?php

namespace Tests\Feature;

use App\Events\VariantBackInStock;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminStockTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_stock_de_cero_a_positivo_dispara_evento(): void
    {
        Event::fake([VariantBackInStock::class]);

        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 0]);

        $this->actingAs($this->admin)
            ->patch("/admin/productos/{$product->id}/variantes/{$variant->id}/stock", [
                'stock' => 5,
            ])
            ->assertRedirect(route('admin.products.edit', $product));

        Event::assertDispatched(VariantBackInStock::class, function (VariantBackInStock $event) use ($variant) {
            return $event->variantId === $variant->id;
        });
        Event::assertDispatchedTimes(VariantBackInStock::class, 1);

        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_stock_positivo_a_positivo_no_dispara_evento(): void
    {
        Event::fake([VariantBackInStock::class]);

        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 5]);

        $this->actingAs($this->admin)
            ->patch("/admin/productos/{$product->id}/variantes/{$variant->id}/stock", [
                'stock' => 8,
            ])
            ->assertRedirect();

        Event::assertNotDispatched(VariantBackInStock::class);
        $this->assertSame(8, $variant->fresh()->stock);
    }

    public function test_stock_cero_a_cero_no_dispara_evento(): void
    {
        Event::fake([VariantBackInStock::class]);

        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 0]);

        $this->actingAs($this->admin)
            ->patch("/admin/productos/{$product->id}/variantes/{$variant->id}/stock", [
                'stock' => 0,
            ])
            ->assertRedirect();

        Event::assertNotDispatched(VariantBackInStock::class);
    }

    public function test_stock_negativo_da_422_y_no_cambia(): void
    {
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 4]);

        $this->actingAs($this->admin)
            ->patch("/admin/productos/{$product->id}/variantes/{$variant->id}/stock", [
                'stock' => -1,
            ])
            ->assertSessionHasErrors('stock');

        $this->assertSame(4, $variant->fresh()->stock);
    }
}

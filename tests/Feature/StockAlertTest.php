<?php

namespace Tests\Feature;

use App\Jobs\NotifyStockBackInStock;
use App\Mail\StockBackInStock;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StockAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
    }

    public function test_aviso_duplicado_no_crea_segunda_fila(): void
    {
        $variant = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail()
            ->variants()
            ->firstOrFail();

        $payload = [
            'email' => 'cliente@example.com',
            'product_variant_id' => $variant->id,
        ];

        $this->postJson('/avisos-stock', $payload)
            ->assertCreated()
            ->assertJson(['message' => 'Te avisamos cuando vuelva el stock.']);

        $this->postJson('/avisos-stock', $payload)
            ->assertCreated()
            ->assertJson(['message' => 'Te avisamos cuando vuelva el stock.']);

        $this->assertSame(1, StockAlert::query()->count());
    }

    public function test_email_invalido_da_422(): void
    {
        $variant = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail()
            ->variants()
            ->firstOrFail();

        $this->postJson('/avisos-stock', [
            'email' => 'no-es-email',
            'product_variant_id' => $variant->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_stock_de_cero_a_positivo_envia_aviso_una_vez_y_borra(): void
    {
        Mail::fake();
        Queue::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        $product = Product::query()
            ->whereHas('productType', fn ($q) => $q->where('code', 'remera'))
            ->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->update(['stock' => 0]);

        StockAlert::query()->create([
            'email' => 'uno@example.com',
            'product_variant_id' => $variant->id,
        ]);
        StockAlert::query()->create([
            'email' => 'dos@example.com',
            'product_variant_id' => $variant->id,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/productos/{$product->id}/variantes/{$variant->id}/stock", [
                'stock' => 3,
            ])
            ->assertRedirect();

        Queue::assertPushed(NotifyStockBackInStock::class, function (NotifyStockBackInStock $job) use ($variant) {
            return $job->variantId === $variant->id;
        });
        Queue::assertPushed(NotifyStockBackInStock::class, 1);

        // El job se ejecuta a mano: en tests QUEUE_CONNECTION=sync no corre con Queue::fake.
        (new NotifyStockBackInStock($variant->id))->handle();

        Mail::assertSent(StockBackInStock::class, 2);
        $this->assertSame(0, StockAlert::query()->where('product_variant_id', $variant->id)->count());

        // Segundo disparo del job no reenvía.
        (new NotifyStockBackInStock($variant->id))->handle();
        Mail::assertSent(StockBackInStock::class, 2);
    }
}

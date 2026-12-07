<?php

namespace Tests\Feature;

use App\Models\PrintSize;
use App\Models\ProductType;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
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

    public function test_admin_actualiza_ajustes(): void
    {
        $types = ProductType::query()->orderBy('id')->get();
        $sizes = PrintSize::query()->orderBy('id')->get();
        $remera = $types->firstWhere('code', 'remera');
        $size10 = $sizes->firstWhere('code', '10cm');

        $payload = [
            'shipping_free_from' => 60000,
            'product_types' => $types->map(fn (ProductType $type) => [
                'id' => $type->id,
                'base_price' => $type->code === 'remera' ? 22000 : $type->base_price,
            ])->values()->all(),
            'print_sizes' => $sizes->map(fn (PrintSize $size) => [
                'id' => $size->id,
                'surcharge' => $size->code === '10cm' ? 3500 : $size->surcharge,
            ])->values()->all(),
        ];

        $this->actingAs($this->admin)
            ->put('/admin/ajustes', $payload)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertSame(60000, Setting::integer('shipping_free_from'));
        $this->assertSame(22000, $remera->fresh()->base_price);
        $this->assertSame(3500, $size10->fresh()->surcharge);

        $this->actingAs($this->admin)
            ->get('/admin/ajustes')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Settings/Edit')
                ->where('shippingFreeFrom', 60000));
    }

    public function test_no_admin_recibe_403_en_ajustes(): void
    {
        $client = User::factory()->create(['is_admin' => false]);

        $this->actingAs($client)
            ->get('/admin/ajustes')
            ->assertForbidden();
    }

    public function test_body_incompleto_da_422_y_no_cambia_nada(): void
    {
        $types = ProductType::query()->orderBy('id')->get();
        $sizes = PrintSize::query()->orderBy('id')->get();

        $this->actingAs($this->admin)
            ->put('/admin/ajustes', [
                'shipping_free_from' => 70000,
                'product_types' => [
                    [
                        'id' => $types->first()->id,
                        'base_price' => 99999,
                    ],
                ],
                'print_sizes' => $sizes->map(fn (PrintSize $size) => [
                    'id' => $size->id,
                    'surcharge' => $size->surcharge,
                ])->values()->all(),
            ])
            ->assertSessionHasErrors('product_types');

        $this->assertSame(50000, Setting::integer('shipping_free_from'));
        $this->assertSame(20000, ProductType::query()->where('code', 'remera')->value('base_price'));
    }
}

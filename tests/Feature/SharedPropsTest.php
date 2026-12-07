<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([CatalogSeeder::class, SettingsSeeder::class]);
    }

    public function test_las_props_compartidas_llegan_en_paginas_inertia(): void
    {
        $this->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Catalog/Index')
                ->where('auth.user', null)
                ->has('printZones', 6)
                ->has('printSizes', 5)
                ->where('shippingFreeFrom', 50000)
                ->where('printZones.0.code', 'front_center')
                ->where('printZones.0.side', 'front')
                ->where('printSizes.0.code', '10cm')
                ->has('printSizes.0.minPx', 2)
                ->where('printSizes.0.allowed.front', true)
                ->where('printSizes.0.allowed.back', true)
                ->where('printSizes.0.allowed.sleeve', true)
                ->where('printSizes.3.code', '40x50')
                ->where('printSizes.3.allowed.front', false)
                ->where('printSizes.3.allowed.back', true)
                ->where('printSizes.3.allowed.sleeve', false)
                ->where('printSizes.4.code', '35x10')
                ->where('printSizes.4.allowed.front', false)
                ->where('printSizes.4.allowed.back', false)
                ->where('printSizes.4.allowed.sleeve', true));
    }

    public function test_auth_expone_is_admin_del_usuario_autenticado(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get('/catalogo')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.is_admin', true));
    }
}

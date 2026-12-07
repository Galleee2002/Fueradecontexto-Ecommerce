<?php

namespace App\Providers;

use App\Contracts\ShippingPricer;
use App\Services\Shipping\UnavailableShippingPricer;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // B5 reemplaza este binding con el proveedor real de Correo Argentino.
        $this->app->bind(ShippingPricer::class, UnavailableShippingPricer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}

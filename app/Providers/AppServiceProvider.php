<?php

namespace App\Providers;

use App\Contracts\MercadoPagoGateway;
use App\Contracts\ShippingPricer;
use App\Services\MercadoPago\SdkMercadoPagoGateway;
use App\Services\Shipping\FakeShippingPricer;
use App\Services\Shipping\Packaging\ConservativePackaging;
use App\Services\Shipping\Packaging\PackagingStrategy;
use App\Services\Shipping\MiCorreoShippingPricer;
use App\Services\Shipping\UnavailableShippingPricer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // B5 reemplaza FakeShippingPricer / UnavailableShippingPricer con Correo Argentino.
        $this->app->bind(ShippingPricer::class, function () {
            return match (config('services.shipping.driver')) {
                'fake' => new FakeShippingPricer,
                'micorreo' => $this->app->make(MiCorreoShippingPricer::class),
                default => new UnavailableShippingPricer,
            };
        });

        $this->app->bind(PackagingStrategy::class, function () {
            return match (config('services.shipping.packaging')) {
                'conservative' => new ConservativePackaging,
                default => throw new \RuntimeException('SHIPPING_PACKAGING no es válido: '.config('services.shipping.packaging')),
            };
        });

        $this->app->bind(MercadoPagoGateway::class, SdkMercadoPagoGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login del admin: 5 intentos por minuto por combinación email + IP.
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}

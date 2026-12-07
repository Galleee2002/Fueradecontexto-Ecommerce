<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;

/**
 * Tarifa fija hasta B5. Solo se usa con SHIPPING_DRIVER=fake.
 */
class FakeShippingPricer implements ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function price(string $postalCode, string $method, array $items): int
    {
        return (int) config('services.shipping.fake_price');
    }
}

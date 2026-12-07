<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingPricer;
use RuntimeException;

/**
 * Placeholder hasta B5. Si lo llaman, el umbral de envío gratis no alcanzó y aún no hay proveedor.
 */
class UnavailableShippingPricer implements ShippingPricer
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function price(string $postalCode, string $method, array $items): int
    {
        throw new RuntimeException('La cotización de envío todavía no está disponible.');
    }
}
